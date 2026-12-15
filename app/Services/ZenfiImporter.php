<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ZenfiReport;
use Illuminate\Support\Facades\Storage;

class ZenfiImporter
{
    public const IMAGE_CATEGORIES = [
        'calificacion' => 'Calificación General',
        'alertas' => 'Alertas de Buró',
        'puntualidad' => 'Puntualidad',
        'uso_creditos' => 'Uso de Créditos',
        'experiencia' => 'Años de Experiencia',
        'cuentas_activas' => 'Cuentas Activas',
        'consultas_buro' => 'Consultas a Buró',
        'detalle_otorgante' => 'Detalle de Otorgante',
        'otra' => 'Captura Adicional',
    ];

    /**
     * Localiza ZENFIS*.zip o carpeta ZENFIS en la raíz del proyecto.
     */
    public function resolveDefaultSource(): ?string
    {
        $candidates = [
            base_path('ZENFIS.zip'),
            base_path('ZENFIS'),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        $zips = array_merge(
            glob(base_path('ZENFIS*.zip')) ?: [],
            glob(base_path('zenfis*.zip')) ?: []
        );
        if (!empty($zips)) {
            rsort($zips);
            return $zips[0];
        }

        return null;
    }

    /**
     * Analiza el ZIP o carpeta de ZENFIS sin escribir en BD ni en disco.
     *
     * @return array{
     *   records: array<string, array<string, mixed>>,
     *   images: list<array{clave: string, entry_name: string, rel_path: string, file_name: string, category: string, label: string, size: int}>,
     *   excel_files: list<string>
     * }
     */
    public function parseSource(string $sourcePath): array
    {
        $entries = $this->collectEntries($sourcePath);
        $isDir = is_dir($sourcePath);

        $zip = null;
        if (!$isDir) {
            $zip = new \ZipArchive();
            if ($zip->open($sourcePath) !== true) {
                throw new \RuntimeException("No se pudo abrir el archivo ZIP: {$sourcePath}");
            }
        }

        $excelEntries = [];
        $images = [];

        try {
            foreach ($entries as $entry) {
                $rel = $entry['rel_path'];
                $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                $base = basename($rel);

                if ($ext === 'xlsx') {
                    $excelEntries[] = $entry;
                    continue;
                }

                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }

                $parts = array_values(array_filter(explode('/', $rel), static fn (string $p): bool => $p !== ''));
                $claveIdx = $this->findClaveSegmentIndex($parts);
                if ($claveIdx === -1) {
                    continue;
                }

                $clave = str_pad($parts[$claveIdx], 4, '0', STR_PAD_LEFT);
                $relUnderClave = implode('/', array_slice($parts, $claveIdx + 1));
                $category = self::classifyImage($relUnderClave);

                $images[] = [
                    'clave' => $clave,
                    'entry_name' => $entry['entry_name'],
                    'rel_path' => $relUnderClave,
                    'file_name' => $base,
                    'category' => $category,
                    'label' => self::IMAGE_CATEGORIES[$category] ?? 'Captura',
                    'size' => $entry['size'],
                ];
            }

            // Ordenar Excel: primero los detallados (más columnas/tamaño), luego los más recientes para completar fechas y nombres limpios
            usort($excelEntries, static fn (array $a, array $b): int => $a['mtime'] <=> $b['mtime']);

            $records = [];
            $excelNames = [];

            foreach ($excelEntries as $entry) {
                $binary = $isDir ? @file_get_contents($entry['entry_name']) : $zip->getFromName($entry['entry_name']);
                if ($binary === false) {
                    continue;
                }
                $excelNames[] = basename($entry['rel_path']);
                $rows = $this->parseXlsxSheet($binary);
                $this->mergeExcelRows($records, $rows);
            }

            // Asegurar que cualquier clave que solo tenga carpeta de imágenes también aparezca
            foreach ($images as $img) {
                $clave = $img['clave'];
                if (!isset($records[$clave])) {
                    $records[$clave] = [
                        'clave' => $clave,
                        'nombre_completo' => "Afiliado {$clave}",
                        'fecha_consulta' => null,
                        'puntos' => null,
                        'estatus_calificacion' => null,
                        'cuentas_activas' => null,
                        'consultas_buro' => null,
                        'alertas' => null,
                        'puntualidad' => null,
                        'uso_creditos' => null,
                        'anos_experiencia' => null,
                        'detalle_cuentas' => [],
                    ];
                }
            }
        } finally {
            if ($zip !== null) {
                $zip->close();
            }
        }

        ksort($records);

        return [
            'records' => $records,
            'images' => $images,
            'excel_files' => $excelNames,
        ];
    }

    /**
     * Importa el concentrado Excel de ZENFIS y todas las capturas al disco public y BD.
     *
     * @return array{reports_synced: int, images_imported: int, clients_linked: int, source: string}
     */
    public function importFromPath(string $sourcePath): array
    {
        $parsed = $this->parseSource($sourcePath);
        $isDir = is_dir($sourcePath);

        $zip = null;
        if (!$isDir) {
            $zip = new \ZipArchive();
            if ($zip->open($sourcePath) !== true) {
                throw new \RuntimeException("No se pudo abrir el archivo ZIP: {$sourcePath}");
            }
        }

        // Mapa de clientes existentes por clave de 4 dígitos
        $clientsByClave = [];
        foreach (Client::select('id', 'clave', 'razon_social')->get() as $c) {
            $cl = trim((string) ($c->clave ?? ''));
            if ($cl !== '' && preg_match('/^\d+$/', $cl)) {
                $clientsByClave[str_pad($cl, 4, '0', STR_PAD_LEFT)] = $c;
            }
        }

        $imagesByClave = [];
        $imagesImported = 0;

        try {
            $disk = Storage::disk('public');

            foreach ($parsed['images'] as $idx => $img) {
                $binary = $isDir ? @file_get_contents($img['entry_name']) : $zip->getFromName($img['entry_name']);
                if ($binary === false) {
                    continue;
                }

                $clave = $img['clave'];
                $ext = strtolower(pathinfo($img['file_name'], PATHINFO_EXTENSION)) ?: 'jpeg';
                $slugPath = preg_replace('/[^A-Za-z0-9_\-]+/', '_', pathinfo($img['rel_path'], PATHINFO_DIRNAME) . '_' . pathinfo($img['file_name'], PATHINFO_FILENAME));
                $slugPath = trim((string) $slugPath, '_');
                $safeFile = sprintf('%02d_%s.%s', $idx + 1, substr($slugPath ?: $img['category'], 0, 80), $ext);
                $storagePath = "zenfi/{$clave}/{$safeFile}";

                $disk->put($storagePath, $binary);

                $imagesByClave[$clave][] = [
                    'path' => $storagePath,
                    'file_name' => $img['file_name'],
                    'rel_path' => $img['rel_path'],
                    'category' => $img['category'],
                    'label' => $img['label'],
                    'size' => strlen($binary),
                    'ocr_text' => null,
                ];
                $imagesImported++;
            }
        } finally {
            if ($zip !== null) {
                $zip->close();
            }
        }

        // Ordenar capturas por prioridad lógica de Zenfi (Calificación primero)
        $order = array_flip(array_keys(self::IMAGE_CATEGORIES));
        foreach ($imagesByClave as $clave => &$list) {
            usort($list, static function (array $a, array $b) use ($order): int {
                $oa = $order[$a['category']] ?? 99;
                $ob = $order[$b['category']] ?? 99;
                return $oa !== $ob ? $oa <=> $ob : strcmp($a['file_name'], $b['file_name']);
            });
        }
        unset($list);

        $reportsSynced = 0;
        $clientsLinked = 0;

        foreach ($parsed['records'] as $clave => $rec) {
            $client = $clientsByClave[$clave] ?? null;
            if ($client !== null) {
                $clientsLinked++;
            }

            $existing = ZenfiReport::where('clave', $clave)->first();
            $newImages = $imagesByClave[$clave] ?? [];

            // Conservar ocr_text previo si el archivo ya existía y conservar capturas subidas manualmente
            if ($existing && is_array($existing->images)) {
                $oldOcrByRel = [];
                $manualUploads = [];
                foreach ($existing->images as $oldImg) {
                    if (!is_array($oldImg)) {
                        continue;
                    }
                    if (!empty($oldImg['manual'])) {
                        $manualUploads[] = $oldImg;
                    } elseif (!empty($oldImg['rel_path']) && !empty($oldImg['ocr_text'])) {
                        $oldOcrByRel[$oldImg['rel_path']] = $oldImg['ocr_text'];
                    }
                }
                foreach ($newImages as &$img) {
                    if (isset($oldOcrByRel[$img['rel_path']])) {
                        $img['ocr_text'] = $oldOcrByRel[$img['rel_path']];
                    }
                }
                unset($img);
                if (!empty($manualUploads)) {
                    $newImages = array_merge($newImages, $manualUploads);
                }
            }

            $nombre = $client ? (string) $client->razon_social : (string) $rec['nombre_completo'];
            $payload = [
                'client_id' => $client?->id,
                'nombre_completo' => $nombre,
                'fecha_consulta' => $rec['fecha_consulta'],
                'puntos' => $rec['puntos'],
                'estatus_calificacion' => $rec['estatus_calificacion'],
                'cuentas_activas' => $rec['cuentas_activas'],
                'consultas_buro' => $rec['consultas_buro'],
                'alertas' => $rec['alertas'],
                'puntualidad' => $rec['puntualidad'],
                'uso_creditos' => $rec['uso_creditos'],
                'anos_experiencia' => $rec['anos_experiencia'],
                'detalle_cuentas' => !empty($rec['detalle_cuentas']) ? $rec['detalle_cuentas'] : null,
                'images' => !empty($newImages) ? $newImages : ($existing?->images ?? []),
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                ZenfiReport::create(array_merge(['clave' => $clave], $payload));
            }
            $reportsSynced++;
        }

        return [
            'reports_synced' => $reportsSynced,
            'images_imported' => $imagesImported,
            'clients_linked' => $clientsLinked,
            'source' => $sourcePath,
        ];
    }

    public static function classifyImage(string $relUnderClave): string
    {
        $low = mb_strtolower($relUnderClave);
        $low = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $low);

        if (str_contains($low, 'alerta')) {
            return 'alertas';
        }
        if (str_contains($low, 'puntualidad') || str_contains($low, 'puntulidad')) {
            return 'puntualidad';
        }
        if (str_contains($low, 'uso de cr') || str_contains($low, 'uso de tus cr')) {
            return 'uso_creditos';
        }
        if (str_contains($low, 'experiencia') || str_contains($low, 'anos')) {
            return 'experiencia';
        }
        if (str_contains($low, 'cuentas activas') || str_contains($low, 'cuenta activa')) {
            return 'cuentas_activas';
        }
        if (str_contains($low, 'buro') || str_contains($low, 'consulta')) {
            return 'consultas_buro';
        }
        if (str_contains($low, 'banco') || str_contains($low, 'financiera') || str_contains($low, 'servicio') || str_contains($low, 'tienda')) {
            return 'detalle_otorgante';
        }

        $base = pathinfo(basename($low), PATHINFO_FILENAME);
        $baseClean = trim(str_replace('.', '', $base));
        if (preg_match('/^\d{1,5}(\s*\(\d+\)|\s*\d+)?$/', $baseClean)) {
            return 'calificacion';
        }

        return 'otra';
    }

    /**
     * Detecta la sección de Zenfi a partir del texto leído dentro de la captura (OCR / Vision).
     * 1) Primero detecta frases exclusivas de la portada principal de puntaje (ej. "calificación crediticia",
     *    "¿De qué se compone tu calificación?", "Actualizar ahora"), porque esa portada muestra abajo tarjetas
     *    que mencionan "Puntualidad" y "Uso de tus créditos".
     * 2) Luego elimina "impacto en tu calificacion" (presente en todas las subpantallas) y revisa el encabezado.
     */
    public static function classifyImageByText(string $text): ?string
    {
        $low = mb_strtolower($text);
        $low = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $low);

        // Quitar primero la frase fija presente en todas las subpantallas para que nunca dispare "calificacion"
        $cleaned = str_replace('impacto en tu calificacion', '', $low);
        $header = mb_substr($cleaned, 0, 220);

        // 1. Pantalla principal de Calificación General (frases exclusivas que NUNCA salen en subpantallas)
        if (
            str_contains($cleaned, 'calificacion crediticia')
            || str_contains($cleaned, 'de que se compone tu calificacion')
            || str_contains($cleaned, 'no tienes calificacion')
            || str_contains($cleaned, 'actualizar ahora')
            || str_contains($cleaned, 'tu calificacion:')
            || str_contains($cleaned, 'tu calificacion ')
            || str_contains($cleaned, 'debes mejorar tu calificacion')
            || str_contains($cleaned, 'buena calificacion')
            || str_contains($cleaned, 'excelente calificacion')
        ) {
            return 'calificacion';
        }

        // 2. Subpantallas específicas por encabezado superior
        if (str_contains($header, 'puntualidad')) {
            return 'puntualidad';
        }
        if (str_contains($header, 'uso de tus creditos') || str_contains($header, 'uso de creditos') || str_contains($header, 'uso de credito')) {
            return 'uso_creditos';
        }
        if (str_contains($header, 'anos de experiencia') || str_contains($header, 'experiencia')) {
            return 'experiencia';
        }
        if (str_contains($header, 'consultas a buro') || str_contains($header, 'consultas de buro')) {
            return 'consultas_buro';
        }
        if (str_contains($header, 'cuentas activas')) {
            return 'cuentas_activas';
        }
        if (str_contains($header, 'alertas')) {
            return 'alertas';
        }

        // 3. Coincidencia por cuerpo completo si el encabezado vino recortado por OCR
        if (str_contains($cleaned, 'robo de identidad') || str_contains($cleaned, 'se registro un nuevo') || str_contains($cleaned, 'se registraron') || str_contains($cleaned, 'marcar como leida')) {
            return 'alertas';
        }
        if (str_contains($cleaned, 'pagos que has realizado a tiempo')) {
            return 'puntualidad';
        }
        if (str_contains($cleaned, 'saldo utilizado en tus tarjetas') || str_contains($cleaned, 'uso de tus creditos')) {
            return 'uso_creditos';
        }
        if (str_contains($cleaned, 'antiguedad de tus creditos') || str_contains($cleaned, 'credito mas antiguo') || str_contains($cleaned, 'anos de experiencia')) {
            return 'experiencia';
        }
        if (str_contains($cleaned, 'han consultado tu historial') || str_contains($cleaned, 'consultas realizadas') || str_contains($cleaned, 'consultas a buro')) {
            return 'consultas_buro';
        }
        if (str_contains($cleaned, 'tus cuentas activas') || str_contains($cleaned, 'cuentas activas')) {
            return 'cuentas_activas';
        }
        if (str_contains($cleaned, 'otorgante') || str_contains($cleaned, 'financiera') || str_contains($cleaned, 'tienda comercial')) {
            return 'detalle_otorgante';
        }

        return null;
    }

    public static function normalizeCategoryKey(string $raw): string
    {
        $low = mb_strtolower(trim($raw));
        $low = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $low);

        if (isset(self::IMAGE_CATEGORIES[$low])) {
            return $low;
        }
        if (str_contains($low, 'calificacion') || str_contains($low, 'score') || str_contains($low, 'puntaje')) {
            return 'calificacion';
        }
        if (str_contains($low, 'alerta')) {
            return 'alertas';
        }
        if (str_contains($low, 'puntualidad')) {
            return 'puntualidad';
        }
        if (str_contains($low, 'uso')) {
            return 'uso_creditos';
        }
        if (str_contains($low, 'experiencia') || str_contains($low, 'anos')) {
            return 'experiencia';
        }
        if (str_contains($low, 'cuentas activas') || str_contains($low, 'cuenta activa')) {
            return 'cuentas_activas';
        }
        if (str_contains($low, 'buro') || str_contains($low, 'consulta')) {
            return 'consultas_buro';
        }
        if (str_contains($low, 'otorgante') || str_contains($low, 'banco') || str_contains($low, 'financiera') || str_contains($low, 'tienda')) {
            return 'detalle_otorgante';
        }

        return 'otra';
    }

    /**
     * Extrae de forma determinista puntaje y métricas principales desde el OCR de las capturas
     * clasificadas, ignorando los rangos fijos de las escalas de Zenfi (456/760, 0-30%, 0-96%, 0-3).
     *
     * @param list<array<string, mixed>> $images
     * @return array<string, int|float>
     */
    public static function extractMetricsFromOcr(array $images): array
    {
        $metrics = [];

        foreach ($images as $img) {
            if (!is_array($img) || empty($img['ocr_text'])) {
                continue;
            }
            $cat = (string) ($img['category'] ?? 'otra');
            $raw = (string) $img['ocr_text'];
            $norm = mb_strtolower($raw);
            $norm = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $norm);

            // Quitar los rangos fijos de referencia de Zenfi para no confundir "0 - 30%" o "0 - 3" con la cifra real
            $noRanges = (string) preg_replace('/\b\d{1,3}\s*[-–]\s*\d{1,3}\s*%?/u', ' ', $norm);
            $noRanges = (string) preg_replace('/\b(99|51)%\s*o\s*mas\b/u', ' ', $noRanges);
            $noRanges = (string) preg_replace('/\b\d{1,2}\s*o\s*mas\b/u', ' ', $noRanges);

            if ($cat === 'calificacion' && !isset($metrics['puntos'])) {
                // Buscar puntaje de 3 dígitos (300..850) excluyendo los extremos fijos 456 y 760 del velocímetro
                if (preg_match('/tu\s+calificacion\D{0,15}(\d{3})\b/u', $noRanges, $m)) {
                    $p = (int) $m[1];
                    if ($p >= 300 && $p <= 850 && $p !== 456 && $p !== 760) {
                        $metrics['puntos'] = $p;
                    }
                }
                if (!isset($metrics['puntos']) && preg_match_all('/\b(\d{3})\b/', $noRanges, $all)) {
                    foreach ($all[1] as $cand) {
                        $p = (int) $cand;
                        if ($p >= 457 && $p <= 759) {
                            $metrics['puntos'] = $p;
                            break;
                        }
                    }
                }
            } elseif ($cat === 'puntualidad' && !isset($metrics['puntualidad'])) {
                if (preg_match('/(\d{1,3}(?:\.\d+)?)\s*%\s*(?:mejorable|regular|excelente|malo|paga)/u', $noRanges, $m)) {
                    $v = (float) $m[1];
                    if ($v >= 0 && $v <= 100) {
                        $metrics['puntualidad'] = round($v, 2);
                    }
                } elseif (preg_match('/\b(\d{1,3}(?:\.\d+)?)\s*%/u', mb_substr($noRanges, 0, 260), $m)) {
                    $v = (float) $m[1];
                    if ($v >= 0 && $v <= 100) {
                        $metrics['puntualidad'] = round($v, 2);
                    }
                }
            } elseif ($cat === 'uso_creditos' && !isset($metrics['uso_creditos'])) {
                if (preg_match('/(\d{1,4}(?:\.\d+)?)\s*%\s*(?:excelente|regular|malo|mejorable)/u', $noRanges, $m)) {
                    $metrics['uso_creditos'] = round((float) $m[1], 2);
                } elseif (preg_match('/\b(\d{1,4}(?:\.\d+)?)\s*%/u', mb_substr($noRanges, 0, 260), $m)) {
                    $metrics['uso_creditos'] = round((float) $m[1], 2);
                }
            } elseif ($cat === 'experiencia' && !isset($metrics['anos_experiencia'])) {
                if (preg_match('/\b(\d{1,2})\s+(?:mejorable|regular|excelente|malo|anos?)\b/u', $noRanges, $m)) {
                    $metrics['anos_experiencia'] = (int) $m[1];
                } elseif (preg_match('/impacto\s+en\s+tu\s+calificacion\s*:?\s*(?:alto|medio|bajo)\D{0,25}\b(\d{1,2})\b/u', $noRanges, $m)) {
                    $metrics['anos_experiencia'] = (int) $m[1];
                }
            } elseif ($cat === 'cuentas_activas' && !isset($metrics['cuentas_activas'])) {
                if (preg_match('/\b(\d{1,3})\s+(?:excelente|regular|mejorable|malo)\b/u', $noRanges, $m)) {
                    $metrics['cuentas_activas'] = (int) $m[1];
                } elseif (preg_match('/tus\s+cuentas\s+activas\D{0,10}\b(\d{1,3})\b/u', $noRanges, $m)) {
                    $metrics['cuentas_activas'] = (int) $m[1];
                }
            } elseif ($cat === 'consultas_buro' && !isset($metrics['consultas_buro'])) {
                if (preg_match('/\b(\d{1,3})\s+(?:excelente|regular|mejorable|malo)\b/u', $noRanges, $m)) {
                    $metrics['consultas_buro'] = (int) $m[1];
                } elseif (preg_match('/consultas\s+realizadas\D{0,15}\b(\d{1,3})\b/u', $noRanges, $m)) {
                    $metrics['consultas_buro'] = (int) $m[1];
                }
            } elseif ($cat === 'alertas' && !isset($metrics['alertas'])) {
                if (str_contains($noRanges, 'no tienes alertas') || str_contains($noRanges, 'sin alertas')) {
                    $metrics['alertas'] = 0;
                } elseif (preg_match('/alertas\D{0,15}\b(\d{1,3})\b/u', mb_substr($noRanges, 0, 180), $m)) {
                    $metrics['alertas'] = (int) $m[1];
                }
            }
        }

        return $metrics;
    }

    /**
     * Ordena una lista de capturas siguiendo el orden estándar de secciones de Zenfi.
     *
     * @param list<array<string, mixed>> $images
     * @return list<array<string, mixed>>
     */
    public static function sortImages(array $images): array
    {
        $order = array_flip(array_keys(self::IMAGE_CATEGORIES));
        usort($images, static function (array $a, array $b) use ($order): int {
            $oa = $order[$a['category'] ?? 'otra'] ?? 99;
            $ob = $order[$b['category'] ?? 'otra'] ?? 99;
            return $oa !== $ob ? $oa <=> $ob : strcmp((string) ($a['file_name'] ?? ''), (string) ($b['file_name'] ?? ''));
        });
        return array_values($images);
    }

    /**
     * @param list<string> $parts
     */
    private function findClaveSegmentIndex(array $parts): int
    {
        if (count($parts) < 2) {
            return -1;
        }
        // Soportar tanto ZENFIS/0046/... como 0046/... directo
        if (preg_match('/^\d{1,4}$/', $parts[0])) {
            return 0;
        }
        if (isset($parts[1]) && preg_match('/^\d{1,4}$/', $parts[1])) {
            return 1;
        }
        return -1;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function parseXlsxSheet(string $binary): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'zenfi_xlsx_');
        if ($tmp === false) {
            return [];
        }
        file_put_contents($tmp, $binary);

        $rows = [];
        $xz = new \ZipArchive();
        try {
            if ($xz->open($tmp) !== true) {
                return [];
            }

            $shared = [];
            $ssXml = $xz->getFromName('xl/sharedStrings.xml');
            if ($ssXml !== false) {
                $ss = @simplexml_load_string($ssXml);
                if ($ss !== false) {
                    foreach ($ss->si as $si) {
                        $text = '';
                        if (isset($si->t)) {
                            $text = (string) $si->t;
                        } else {
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                        }
                        $shared[] = $text;
                    }
                }
            }

            $sheetXml = $xz->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                return [];
            }
            $sheet = @simplexml_load_string($sheetXml);
            if ($sheet === false || !isset($sheet->sheetData)) {
                return [];
            }

            foreach ($sheet->sheetData->row as $rowNode) {
                $rNum = (int) $rowNode['r'];
                $rowData = [];
                foreach ($rowNode->c as $cell) {
                    $ref = preg_replace('/\d+/', '', (string) $cell['r']);
                    $type = (string) $cell['t'];
                    $val = '';
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $val = $shared[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = (string) ($cell->is->t ?? '');
                    } elseif (isset($cell->v)) {
                        $val = (string) $cell->v;
                    }
                    $val = trim($val);
                    if ($val !== '') {
                        $rowData[$ref] = $val;
                    }
                }
                if (!empty($rowData)) {
                    $rows[$rNum] = $rowData;
                }
            }
        } finally {
            $xz->close();
            @unlink($tmp);
        }

        return $rows;
    }

    /**
     * @param array<string, array<string, mixed>> $records
     * @param array<int, array<string, string>> $rows
     */
    private function mergeExcelRows(array &$records, array $rows): void
    {
        // Detectar si es la hoja detallada (tiene columna E = "Cuentas Activas") o la resumida (E = "Ligas")
        $isDetailed = false;
        $groupHeaders = [];
        foreach ([2, 3] as $hdrRow) {
            if (!isset($rows[$hdrRow])) {
                continue;
            }
            $eVal = mb_strtolower($rows[$hdrRow]['E'] ?? '');
            if (str_contains($eVal, 'cuenta')) {
                $isDetailed = true;
            }
            if (isset($rows[$hdrRow]['K']) && !str_contains(mb_strtolower($rows[$hdrRow]['K']), 'uso')) {
                $groupHeaders = $rows[$hdrRow];
            }
        }

        $breakdownPairs = [
            ['K', 'L'], ['M', 'N'], ['O', 'P'], ['Q', 'R'], ['S', 'T'], ['U', 'V'],
            ['W', 'X'], ['Y', 'Z'], ['AA', 'AB'], ['AC', 'AD'], ['AE', 'AF'],
            ['AG', 'AH'], ['AI', 'AJ'], ['AK', 'AL'],
        ];

        foreach ($rows as $row) {
            $rawClave = trim($row['A'] ?? '');
            if ($rawClave === '' || !preg_match('/^\d{1,5}$/', $rawClave)) {
                continue;
            }

            $clave = str_pad($rawClave, 4, '0', STR_PAD_LEFT);
            if (!isset($records[$clave])) {
                $records[$clave] = [
                    'clave' => $clave,
                    'nombre_completo' => '',
                    'fecha_consulta' => null,
                    'puntos' => null,
                    'estatus_calificacion' => null,
                    'cuentas_activas' => null,
                    'consultas_buro' => null,
                    'alertas' => null,
                    'puntualidad' => null,
                    'uso_creditos' => null,
                    'anos_experiencia' => null,
                    'detalle_cuentas' => [],
                ];
            }

            $name = trim($row['B'] ?? '');
            // Evitar sobrescribir nombre limpio con error de fórmula pegada como "An+B4:AK14drea"
            if ($name !== '' && !str_contains($name, '+B') && ($records[$clave]['nombre_completo'] === '' || !$isDetailed)) {
                $records[$clave]['nombre_completo'] = $name;
            } elseif ($records[$clave]['nombre_completo'] === '' && $name !== '') {
                $records[$clave]['nombre_completo'] = $name;
            }

            $fecha = $this->parseExcelDate($row['C'] ?? null);
            if ($fecha !== null) {
                $records[$clave]['fecha_consulta'] = $fecha;
            }

            $rawPuntos = trim($row['D'] ?? '');
            if ($rawPuntos !== '') {
                if (is_numeric($rawPuntos)) {
                    $pts = (int) round((float) $rawPuntos);
                    $records[$clave]['puntos'] = $pts;
                    $records[$clave]['estatus_calificacion'] = self::scoreLabel($pts);
                } else {
                    $records[$clave]['estatus_calificacion'] = $rawPuntos;
                }
            }

            if ($isDetailed) {
                if (isset($row['E']) && is_numeric($row['E'])) {
                    $records[$clave]['cuentas_activas'] = (int) round((float) $row['E']);
                }
                if (isset($row['F']) && is_numeric($row['F'])) {
                    $records[$clave]['consultas_buro'] = (int) round((float) $row['F']);
                }
                if (isset($row['G']) && is_numeric($row['G'])) {
                    $records[$clave]['alertas'] = (int) round((float) $row['G']);
                }
                if (isset($row['H']) && is_numeric($row['H'])) {
                    $records[$clave]['puntualidad'] = $this->normalizePercent((float) $row['H']);
                }
                if (isset($row['I']) && is_numeric($row['I'])) {
                    $records[$clave]['uso_creditos'] = $this->normalizePercent((float) $row['I']);
                }
                if (isset($row['J']) && is_numeric($row['J'])) {
                    $records[$clave]['anos_experiencia'] = (int) round((float) $row['J']);
                }

                $detalle = [];
                foreach ($breakdownPairs as [$colUso, $colPunt]) {
                    if (!isset($row[$colUso]) && !isset($row[$colPunt])) {
                        continue;
                    }
                    $tipo = trim($groupHeaders[$colUso] ?? 'Cuenta');
                    $detalle[] = [
                        'tipo' => $tipo,
                        'uso' => isset($row[$colUso]) && is_numeric($row[$colUso]) ? $this->normalizePercent((float) $row[$colUso]) : null,
                        'puntualidad' => isset($row[$colPunt]) && is_numeric($row[$colPunt]) ? $this->normalizePercent((float) $row[$colPunt]) : null,
                    ];
                }
                if (!empty($detalle)) {
                    $records[$clave]['detalle_cuentas'] = $detalle;
                }
            }
        }
    }

    public static function scoreLabel(?int $puntos): string
    {
        if ($puntos === null) {
            return 'Sin calificación';
        }
        if ($puntos >= 700) {
            return 'Excelente';
        }
        if ($puntos >= 650) {
            return 'Buena';
        }
        if ($puntos >= 600) {
            return 'Regular';
        }
        return 'Baja';
    }

    private function normalizePercent(float $val): float
    {
        // En Excel los porcentajes se guardan como 0.85 -> 85.00; si alguien ya capturó 85, conservarlo
        if ($val <= 3.0) {
            return round($val * 100, 2);
        }
        return round($val, 2);
    }

    private function parseExcelDate(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $raw = trim($raw);
        if (is_numeric($raw)) {
            $serial = (int) floor((float) $raw);
            if ($serial > 20000 && $serial < 80000) {
                $dt = (new \DateTimeImmutable('1899-12-30'))->modify("+{$serial} days");
                return $dt->format('Y-m-d');
            }
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    /**
     * @return list<array{entry_name: string, rel_path: string, size: int, mtime: int}>
     */
    private function collectEntries(string $sourcePath): array
    {
        $entries = [];

        if (is_dir($sourcePath)) {
            $base = rtrim($sourcePath, DIRECTORY_SEPARATOR);
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $fileInfo) {
                if (!$fileInfo->isFile()) {
                    continue;
                }
                $full = $fileInfo->getPathname();
                $rel = ltrim(substr($full, strlen($base)), DIRECTORY_SEPARATOR);
                if ($this->isIgnoredPath($rel)) {
                    continue;
                }
                $entries[] = [
                    'entry_name' => $full,
                    'rel_path' => str_replace('\\', '/', $rel),
                    'size' => (int) $fileInfo->getSize(),
                    'mtime' => (int) $fileInfo->getMTime(),
                ];
            }
            return $entries;
        }

        $zip = new \ZipArchive();
        if ($zip->open($sourcePath) !== true) {
            throw new \RuntimeException("No se pudo abrir el archivo ZIP: {$sourcePath}");
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_ends_with($name, '/') || $this->isIgnoredPath($name)) {
                continue;
            }
            $stat = $zip->statIndex($i);
            $entries[] = [
                'entry_name' => $name,
                'rel_path' => $name,
                'size' => is_array($stat) ? (int) ($stat['size'] ?? 0) : 0,
                'mtime' => is_array($stat) ? (int) ($stat['mtime'] ?? 0) : 0,
            ];
        }

        $zip->close();

        return $entries;
    }

    private function isIgnoredPath(string $path): bool
    {
        $norm = str_replace('\\', '/', $path);
        $base = basename($norm);
        $lower = strtolower($base);

        return str_contains($norm, '__MACOSX/')
            || str_starts_with($base, '._')
            || str_starts_with($base, '~$')
            || $lower === '.ds_store'
            || $lower === 'thumbs.db'
            || $lower === 'desktop.ini';
    }
}
