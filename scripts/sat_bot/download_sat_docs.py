#!/usr/bin/env python3
"""
Bot headless (Playwright) para descargar mensualmente del portal del SAT:
  1. Constancia de Situación Fiscal (CSF) -> csf_YYYY_MM.pdf
  2. Opinión de Cumplimiento (32-D)       -> opinion_YYYY_MM.pdf

Autenticación: e.firma (FIEL: .cer + .key + contraseña vía variable de entorno).
Seguridad:
  - Los archivos .cer y .key residen fuera de public/ (storage/app/private/...).
  - La contraseña SOLO se recibe por env var (SAT_FIEL_PASSWORD) y nunca se imprime en logs.
  - Si aparece un CAPTCHA inesperado o reto anti-bot, se detiene limpiamente y guarda captura.

Salida estándar (última línea): JSON estructurado consumido por `php artisan sat:download-monthly`.
"""

import json
import logging
import os
import re
import sys
import time
from datetime import datetime
from pathlib import Path
from typing import Any, Dict, Optional

from playwright.sync_api import (
    BrowserContext,
    Frame,
    Page,
    TimeoutError as PlaywrightTimeoutError,
    sync_playwright,
)

# URLs oficiales del SAT (trámites con acceso por e.firma)
SAT_CSF_URL = os.environ.get(
    "SAT_CSF_URL",
    "https://wwwmat.sat.gob.mx/aplicacion/53027/genera-tu-constancia-de-situacion-fiscal",
)
SAT_CSF_DIRECT_URL = os.environ.get(
    "SAT_CSF_DIRECT_URL",
    "https://rfcampc.siat.sat.gob.mx/PTSC/IdcSiat/IdcGeneraConstancia.jsf",
)
SAT_OPINION_URL = os.environ.get(
    "SAT_OPINION_URL",
    "https://ptsc32d.clouda.sat.gob.mx/?/reporteOpinion32DContribuyente",
)


def setup_logger(debug_dir: Path, period: str) -> logging.Logger:
    debug_dir.mkdir(parents=True, exist_ok=True)
    log_file = debug_dir / f"sat_bot_{period.replace('-', '_')}.log"
    logger = logging.getLogger("sat_bot")
    logger.setLevel(logging.INFO)
    logger.handlers.clear()

    fh = logging.FileHandler(log_file, encoding="utf-8")
    fh.setFormatter(logging.Formatter("%(asctime)s [%(levelname)s] %(message)s"))
    logger.addHandler(fh)
    return logger


def save_error_screenshot(page: Optional[Page], debug_dir: Path, rfc: str, step: str, logger: logging.Logger) -> Optional[str]:
    if page is None:
        return None
    try:
        date_stamp = datetime.now().strftime("%Y_%m_%d")
        safe_rfc = re.sub(r"[^A-Za-z0-9]", "", rfc or "SINRFC").upper()
        safe_step = re.sub(r"[^a-z0-9_]", "_", step.lower())
        filename = f"error_{date_stamp}_{safe_rfc}_{safe_step}.png"
        shot_path = debug_dir / filename
        page.screenshot(path=str(shot_path), full_page=True, timeout=15000)
        logger.info("Captura de error guardada en: %s", shot_path)
        return str(shot_path)
    except Exception as exc:
        logger.warning("No se pudo tomar captura de error (%s): %s", step, exc)
        return None


def assert_no_captcha_gate(page: Page) -> None:
    """Si el portal presenta CAPTCHA en lugar de e.firma, aborta sin intentar resolverlo."""
    content = ""
    try:
        content = page.content().lower()
    except Exception:
        return

    # Si ya estamos en el formulario de e.firma (.cer/.key), no es pantalla de captcha CIEC
    if "filecertificate" in content or "fileprivatekey" in content:
        return

    captcha_markers = [
        "g-recaptcha",
        "hcaptcha",
        "cf-turnstile",
        "verifica que eres humano",
        "verify you are human",
    ]
    for marker in captcha_markers:
        if marker in content:
            raise RuntimeError(f"Reto anti-bot/CAPTCHA detectado ({marker}); ejecución detenida por seguridad.")


def is_sat_login_page(page: Page) -> bool:
    url = (page.url or "").lower()
    if any(k in url for k in ("login.mat.sat.gob.mx", "nidp/app/login", "loginsat", "siat.sat.gob.mx/nidp")):
        return True
    try:
        return (
            page.locator("#buttonFiel, #fileCertificate, #filePrivateKey, input[name='Ecom_User_ID']").count() > 0
        )
    except Exception:
        return False


def login_with_efirma(
    page: Page,
    cer_path: Path,
    key_path: Path,
    password: str,
    timeout_ms: int,
    logger: logging.Logger,
) -> None:
    """Autentica en el portal del SAT usando la pestaña oficial de e.firma (FIEL)."""
    logger.info("Verificando pantalla de autenticación SAT (%s)", page.url)

    # Cambiar de CIEC (contraseña con captcha) a la pestaña oficial de e.firma
    fiel_btn = page.locator("#buttonFiel, button:has-text('e.firma'), a:has-text('e.firma')").first
    try:
        if fiel_btn.is_visible(timeout=5000):
            logger.info("Cambiando a método de acceso e.firma")
            fiel_btn.click(timeout=10000)
            page.wait_for_timeout(1200)
    except Exception:
        pass

    assert_no_captcha_gate(page)

    cer_input = page.locator("#fileCertificate, input[type='file'][name*='cer' i], input[type='file'][accept*='cer' i]").first
    key_input = page.locator("#filePrivateKey, input[type='file'][name*='key' i], input[type='file'][accept*='key' i]").first
    pwd_input = page.locator("#privateKeyPassword, input[type='password']").first
    submit_btn = page.locator("#submit, input[type='submit'][value*='Enviar' i], button:has-text('Enviar')").first

    cer_input.wait_for(state="attached", timeout=timeout_ms)
    cer_input.set_input_files(str(cer_path))
    key_input.set_input_files(str(key_path))
    pwd_input.fill(password)

    # Esperar breve validación client-side del RFC por el JS del SAT antes de enviar
    page.wait_for_timeout(1000)
    logger.info("Enviando credenciales e.firma al SAT")
    submit_btn.click(timeout=15000)

    # Esperar redirección fuera del login o detectar error de credenciales
    deadline = time.time() + (timeout_ms / 1000.0)
    while time.time() < deadline:
        page.wait_for_timeout(800)
        # Detectar alerta de contraseña incorrecta / FIEL revocada o vencida
        err_loc = page.locator("#divMsgError, .alert-danger, .mensajeError, #msgError").first
        try:
            if err_loc.is_visible(timeout=200):
                err_txt = (err_loc.inner_text() or "").strip()
                if err_txt:
                    raise RuntimeError(f"Error de autenticación SAT (e.firma): {err_txt}")
        except RuntimeError:
            raise
        except Exception:
            pass

        if not is_sat_login_page(page):
            logger.info("Sesión autenticada en SAT (%s)", page.url)
            return

    raise TimeoutError("Tiempo de espera agotado esperando redirección tras autenticar con e.firma.")


def is_valid_pdf(data: bytes) -> bool:
    return bool(data) and len(data) > 512 and data[:5] == b"%PDF-"


def write_pdf_atomic(target: Path, data: bytes) -> None:
    if not is_valid_pdf(data):
        raise RuntimeError(f"El archivo interceptado no es un PDF válido (tamaño={len(data)} bytes).")
    target.parent.mkdir(parents=True, exist_ok=True)
    tmp = target.with_suffix(".pdf.tmp")
    tmp.write_bytes(data)
    tmp.replace(target)


def find_frame_with_selector(page: Page, selector: str, timeout_ms: int) -> Optional[Frame]:
    deadline = time.time() + (timeout_ms / 1000.0)
    while time.time() < deadline:
        for frame in page.frames:
            try:
                if frame.locator(selector).first.is_visible(timeout=300):
                    return frame
            except Exception:
                continue
        page.wait_for_timeout(600)
    return None


def capture_pdf_from_popup_or_response(
    context: BrowserContext,
    page: Page,
    trigger_fn,
    timeout_ms: int,
    logger: logging.Logger,
) -> bytes:
    """Ejecuta una acción y captura el PDF resultante vía descarga, respuesta HTTP o popup."""
    captured_pdf: Dict[str, Optional[bytes]] = {"data": None}
    popup_ref: Dict[str, Optional[Page]] = {"page": None}

    def on_response(resp):
        if captured_pdf["data"] is not None:
            return
        try:
            ct = (resp.headers.get("content-type") or "").lower()
            if "application/pdf" in ct or resp.url.lower().endswith(".pdf"):
                body = resp.body()
                if is_valid_pdf(body):
                    captured_pdf["data"] = body
                    logger.info("PDF interceptado por respuesta HTTP (%d bytes)", len(body))
        except Exception:
            pass

    def on_page(new_page: Page):
        popup_ref["page"] = new_page
        new_page.on("response", on_response)

    page.on("response", on_response)
    context.on("page", on_page)

    try:
        try:
            with page.expect_download(timeout=min(20000, timeout_ms)) as dl_info:
                trigger_fn()
            dl = dl_info.value
            tmp_path = dl.path()
            if tmp_path:
                data = Path(tmp_path).read_bytes()
                if is_valid_pdf(data):
                    logger.info("PDF obtenido vía descarga directa (%d bytes)", len(data))
                    return data
        except PlaywrightTimeoutError:
            pass

        # Esperar respuesta interceptada o popup con visor PDF
        deadline = time.time() + (timeout_ms / 1000.0)
        while time.time() < deadline:
            if captured_pdf["data"] is not None:
                return captured_pdf["data"]

            pop = popup_ref["page"]
            if pop is not None and not pop.is_closed():
                try:
                    pop.wait_for_load_state("networkidle", timeout=4000)
                except Exception:
                    pass
                # Intentar descargar el URL del popup usando las cookies de sesión del contexto
                pop_url = pop.url or ""
                if pop_url.startswith("http"):
                    try:
                        api_resp = context.request.get(pop_url, timeout=20000)
                        body = api_resp.body()
                        if is_valid_pdf(body):
                            logger.info("PDF obtenido desde URL del popup (%d bytes)", len(body))
                            return body
                    except Exception:
                        pass

                # Revisar <embed> / <iframe> / <object> dentro del popup
                try:
                    for sel in ("embed[src]", "iframe[src]", "object[data]"):
                        loc = pop.locator(sel).first
                        if loc.count() > 0:
                            src = loc.get_attribute("src") or loc.get_attribute("data") or ""
                            if src.startswith("http"):
                                api_resp = context.request.get(src, timeout=20000)
                                body = api_resp.body()
                                if is_valid_pdf(body):
                                    logger.info("PDF extraído de visor embebido en popup (%d bytes)", len(body))
                                    return body
                except Exception:
                    pass

            page.wait_for_timeout(700)

        raise TimeoutError("No se pudo interceptar el PDF generado por el portal del SAT.")
    finally:
        try:
            page.remove_listener("response", on_response)
        except Exception:
            pass
        try:
            context.remove_listener("page", on_page)
        except Exception:
            pass
        if popup_ref["page"] is not None and not popup_ref["page"].is_closed():
            try:
                popup_ref["page"].close()
            except Exception:
                pass


def download_csf(
    context: BrowserContext,
    page: Page,
    cer_path: Path,
    key_path: Path,
    password: str,
    target_path: Path,
    timeout_ms: int,
    logger: logging.Logger,
) -> None:
    logger.info("Iniciando descarga de Constancia de Situación Fiscal (CSF)")
    page.goto(SAT_CSF_DIRECT_URL, wait_until="domcontentloaded", timeout=timeout_ms)
    page.wait_for_timeout(1500)

    if is_sat_login_page(page):
        login_with_efirma(page, cer_path, key_path, password, timeout_ms, logger)
        page.wait_for_timeout(2000)

    # Si no cargó directo el módulo de generación, intentar vía página del trámite SAT
    btn_selector = "button:has-text('Generar Constancia'), input[value*='Generar Constancia' i], a:has-text('Generar Constancia')"
    frame = find_frame_with_selector(page, btn_selector, timeout_ms=20000)
    if frame is None:
        logger.info("Reintentando navegación de CSF vía página principal del trámite")
        page.goto(SAT_CSF_URL, wait_until="domcontentloaded", timeout=timeout_ms)
        page.wait_for_timeout(2000)
        if is_sat_login_page(page):
            login_with_efirma(page, cer_path, key_path, password, timeout_ms, logger)
        frame = find_frame_with_selector(page, btn_selector, timeout_ms=timeout_ms)

    if frame is None:
        raise RuntimeError("No se encontró el botón 'Generar Constancia' dentro de los iframes del SAT.")

    # Scroll horizontal/vertical al botón (el SAT suele colocarlo a la derecha dentro del iframe)
    btn = frame.locator(btn_selector).first
    btn.scroll_into_view_if_needed(timeout=10000)

    pdf_bytes = capture_pdf_from_popup_or_response(
        context=context,
        page=page,
        trigger_fn=lambda: btn.click(timeout=15000),
        timeout_ms=timeout_ms,
        logger=logger,
    )
    write_pdf_atomic(target_path, pdf_bytes)
    logger.info("CSF guardada correctamente en %s (%d bytes)", target_path, len(pdf_bytes))


def download_opinion_32d(
    context: BrowserContext,
    page: Page,
    cer_path: Path,
    key_path: Path,
    password: str,
    target_path: Path,
    timeout_ms: int,
    logger: logging.Logger,
) -> None:
    logger.info("Iniciando descarga de Opinión de Cumplimiento (32-D)")
    captured: Dict[str, Optional[bytes]] = {"data": None}

    def on_response(resp):
        if captured["data"] is not None:
            return
        try:
            ct = (resp.headers.get("content-type") or "").lower()
            if "application/pdf" in ct or "reporteopinion32d" in resp.url.lower():
                body = resp.body()
                if is_valid_pdf(body):
                    captured["data"] = body
                    logger.info("Opinión 32-D interceptada automáticamente (%d bytes)", len(body))
        except Exception:
            pass

    page.on("response", on_response)
    try:
        page.goto(SAT_OPINION_URL, wait_until="domcontentloaded", timeout=timeout_ms)
        page.wait_for_timeout(1500)

        if is_sat_login_page(page):
            login_with_efirma(page, cer_path, key_path, password, timeout_ms, logger)
            page.wait_for_timeout(2000)

        # Esperar generación automática o botón de descarga/consulta en el portal 32-D
        deadline = time.time() + (timeout_ms / 1000.0)
        clicked_action = False
        while time.time() < deadline:
            if captured["data"] is not None:
                write_pdf_atomic(target_path, captured["data"])
                logger.info("Opinión 32-D guardada en %s (%d bytes)", target_path, len(captured["data"]))
                return

            # Revisar si el PDF está embebido en iframe/embed/object (data:application/pdf;base64 o URL)
            for f in page.frames:
                try:
                    for sel in ("iframe[src]", "embed[src]", "object[data]"):
                        loc = f.locator(sel).first
                        if loc.count() > 0:
                            src = loc.get_attribute("src") or loc.get_attribute("data") or ""
                            if src.startswith("data:application/pdf;base64,"):
                                import base64

                                raw = base64.b64decode(src.split(",", 1)[1])
                                if is_valid_pdf(raw):
                                    write_pdf_atomic(target_path, raw)
                                    logger.info("Opinión 32-D decodificada desde data-URI (%d bytes)", len(raw))
                                    return
                            elif src.startswith("http") and ("pdf" in src.lower() or "opinion" in src.lower()):
                                resp = context.request.get(src, timeout=20000)
                                body = resp.body()
                                if is_valid_pdf(body):
                                    write_pdf_atomic(target_path, body)
                                    logger.info("Opinión 32-D descargada desde visor (%d bytes)", len(body))
                                    return
                except Exception:
                    continue

            # Si existe un botón de Consultar / Descargar en la vista 32-D, accionarlo una vez
            if not clicked_action:
                action_btn = page.locator(
                    "button:has-text('Descargar'), a:has-text('Descargar'), button:has-text('Consultar'), input[value*='Consultar' i]"
                ).first
                try:
                    if action_btn.is_visible(timeout=500):
                        clicked_action = True
                        logger.info("Pulsando botón de descarga/consulta en módulo 32-D")
                        pdf_bytes = capture_pdf_from_popup_or_response(
                            context=context,
                            page=page,
                            trigger_fn=lambda: action_btn.click(timeout=10000),
                            timeout_ms=25000,
                            logger=logger,
                        )
                        write_pdf_atomic(target_path, pdf_bytes)
                        logger.info("Opinión 32-D guardada en %s (%d bytes)", target_path, len(pdf_bytes))
                        return
                except Exception:
                    pass

            page.wait_for_timeout(1000)

        raise TimeoutError("No se recibió el PDF de Opinión de Cumplimiento (32-D) dentro del tiempo límite.")
    finally:
        try:
            page.remove_listener("response", on_response)
        except Exception:
            pass


def logout_sat(page: Page, logger: logging.Logger) -> None:
    """Cierra la sesión activa en el SAT para evitar sesiones colgadas."""
    try:
        logout_loc = page.locator(
            "a:has-text('Cerrar sesión'), button:has-text('Cerrar sesión'), a:has-text('Salir'), a[href*='logout' i]"
        ).first
        if logout_loc.is_visible(timeout=3000):
            logout_loc.click(timeout=8000)
            page.wait_for_timeout(1200)
            logger.info("Sesión SAT cerrada correctamente.")
    except Exception as exc:
        logger.info("Cierre explícito de sesión SAT omitido (%s)", exc)


def run_with_retries(fn, retries: int, step_name: str, page: Page, debug_dir: Path, rfc: str, logger: logging.Logger) -> Dict[str, Any]:
    last_error = ""
    last_shot = None
    attempts = 0
    for attempt in range(1, max(1, retries) + 1):
        attempts = attempt
        try:
            fn()
            return {"status": "ok", "attempts": attempts, "error": None, "screenshot": None}
        except Exception as exc:
            last_error = str(exc)
            logger.error("[%s] Intento %d/%d falló: %s", step_name, attempt, retries, last_error)
            last_shot = save_error_screenshot(page, debug_dir, rfc, f"{step_name}_try{attempt}", logger)
            if "CAPTCHA" in last_error or "e.firma" in last_error:
                # No reintentar si el SAT rechazó la FIEL o mostró CAPTCHA
                break
            if attempt < retries:
                backoff = min(30, 8 * attempt)
                logger.info("Esperando %ds antes de reintentar %s...", backoff, step_name)
                time.sleep(backoff)

    return {
        "status": "error",
        "attempts": attempts,
        "error": last_error,
        "screenshot": last_shot,
    }


def main() -> int:
    cer_path = Path(os.environ.get("SAT_CER_PATH", ""))
    key_path = Path(os.environ.get("SAT_KEY_PATH", ""))
    password = os.environ.get("SAT_FIEL_PASSWORD", "")
    output_dir = Path(os.environ.get("SAT_OUTPUT_DIR", ""))
    debug_dir = Path(os.environ.get("SAT_DEBUG_DIR", "storage/logs/sat_bot"))
    period = os.environ.get("SAT_PERIOD", datetime.now().strftime("%Y-%m"))
    rfc = os.environ.get("SAT_RFC", "UNKNOWN")
    requested_docs = [d.strip().lower() for d in os.environ.get("SAT_DOCS", "csf,opinion").split(",") if d.strip()]
    retries = max(1, min(5, int(os.environ.get("SAT_RETRIES", "3"))))
    timeout_ms = max(15000, int(os.environ.get("SAT_TIMEOUT_MS", "60000")))

    logger = setup_logger(debug_dir, period)
    period_under = period.replace("-", "_")

    result: Dict[str, Any] = {
        "ok": False,
        "rfc": rfc,
        "period": period,
        "csf": {"status": "skipped", "file_path": None, "attempts": 0, "error": None, "screenshot": None},
        "opinion": {"status": "skipped", "file_path": None, "attempts": 0, "error": None, "screenshot": None},
    }

    if not cer_path.is_file() or not key_path.is_file() or not password:
        msg = "Credenciales FIEL incompletas (.cer, .key o contraseña faltantes)."
        logger.error("[%s] %s", rfc, msg)
        for key in requested_docs:
            if key in result:
                result[key]["status"] = "error"
                result[key]["error"] = msg
        print(json.dumps(result, ensure_ascii=False))
        return 1

    output_dir.mkdir(parents=True, exist_ok=True)
    csf_target = output_dir / f"csf_{period_under}.pdf"
    opinion_target = output_dir / f"opinion_{period_under}.pdf"

    logger.info("=== Iniciando descarga SAT | RFC=%s | Periodo=%s | Docs=%s ===", rfc, period, ",".join(requested_docs))

    with sync_playwright() as p:
        browser = p.chromium.launch(
            headless=True,
            args=["--no-sandbox", "--disable-dev-shm-usage", "--disable-gpu"],
        )
        context = browser.new_context(
            accept_downloads=True,
            locale="es-MX",
            timezone_id="America/Mexico_City",
            viewport={"width": 1366, "height": 900},
            ignore_https_errors=False,
        )
        page = context.new_page()
        page.set_default_timeout(timeout_ms)

        try:
            if "csf" in requested_docs:
                csf_res = run_with_retries(
                    fn=lambda: download_csf(context, page, cer_path, key_path, password, csf_target, timeout_ms, logger),
                    retries=retries,
                    step_name="csf",
                    page=page,
                    debug_dir=debug_dir,
                    rfc=rfc,
                    logger=logger,
                )
                csf_res["file_path"] = str(csf_target) if csf_res["status"] == "ok" else None
                result["csf"] = csf_res

            if "opinion" in requested_docs:
                op_res = run_with_retries(
                    fn=lambda: download_opinion_32d(context, page, cer_path, key_path, password, opinion_target, timeout_ms, logger),
                    retries=retries,
                    step_name="opinion",
                    page=page,
                    debug_dir=debug_dir,
                    rfc=rfc,
                    logger=logger,
                )
                op_res["file_path"] = str(opinion_target) if op_res["status"] == "ok" else None
                result["opinion"] = op_res
        finally:
            logout_sat(page, logger)
            context.close()
            browser.close()

    statuses = [result[k]["status"] for k in requested_docs if k in result]
    result["ok"] = all(s == "ok" for s in statuses) and len(statuses) > 0
    print(json.dumps(result, ensure_ascii=False))
    return 0 if result["ok"] else 2


if __name__ == "__main__":
    sys.exit(main())
