<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\IntranetDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OnlyOfficeController extends Controller
{
    private const SUPPORTED_EXTENSIONS = ['docx', 'doc', 'odt', 'rtf'];
    private const EDITABLE_EXTENSIONS = ['docx', 'odt', 'rtf'];
    private const TOKEN_TTL_SECONDS = 14400; // 4 horas

    public function documentConfig(Request $request, ClientDocument $document): JsonResponse
    {
        $ext = strtolower((string) ($document->file_extension ?: pathinfo((string) $document->file_name, PATHINFO_EXTENSION)));
        if (!in_array($ext, self::SUPPORTED_EXTENSIONS, true)) {
            return response()->json(['message' => 'Este archivo no es un documento Word compatible.'], 422);
        }

        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            return response()->json(['message' => 'El archivo físico no se encontró en el servidor.'], 404);
        }

        return $this->buildEditorResponse($request, [
            'kind' => 'document',
            'document_id' => $document->id,
            'client_id' => $document->client_id,
            'file_path' => $document->file_path,
            'file_name' => $document->file_name ?: basename($document->file_path),
            'title' => $document->title ?: ($document->file_name ?: 'Documento Word'),
            'ext' => $ext,
            'key_seed' => "doc_{$document->id}",
        ]);
    }

    public function contractConfig(Request $request, Client $client, int $bankIndex, int $contractIndex): JsonResponse
    {
        $bancos = is_array($client->bancos) ? $client->bancos : [];
        $contrato = $bancos[$bankIndex]['contratos'][$contractIndex] ?? null;

        if (!is_array($contrato) || empty($contrato['path'])) {
            return response()->json(['message' => 'Contrato no encontrado.'], 404);
        }

        $ext = strtolower((string) ($contrato['ext'] ?? pathinfo((string) ($contrato['name'] ?? $contrato['path']), PATHINFO_EXTENSION)));
        if (!in_array($ext, self::SUPPORTED_EXTENSIONS, true)) {
            return response()->json(['message' => 'Este contrato no es un documento Word editable.'], 422);
        }

        if (!Storage::disk('public')->exists($contrato['path'])) {
            return response()->json(['message' => 'El archivo del contrato no se encontró en el servidor.'], 404);
        }

        return $this->buildEditorResponse($request, [
            'kind' => 'contract',
            'client_id' => $client->id,
            'bank_index' => $bankIndex,
            'contract_index' => $contractIndex,
            'file_path' => $contrato['path'],
            'file_name' => $contrato['name'] ?? basename((string) $contrato['path']),
            'title' => $contrato['name'] ?? 'Contrato Word',
            'ext' => $ext,
            'key_seed' => "contract_{$client->id}_{$bankIndex}_{$contractIndex}",
        ]);
    }

    public function intranetDocumentConfig(Request $request, IntranetDocument $document): JsonResponse
    {
        $ext = strtolower((string) ($document->file_extension ?: pathinfo((string) $document->file_name, PATHINFO_EXTENSION)));
        if (!in_array($ext, self::SUPPORTED_EXTENSIONS, true)) {
            return response()->json(['message' => 'Este archivo de Intranet no es un documento Word compatible.'], 422);
        }

        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            return response()->json(['message' => 'El archivo físico no se encontró en el servidor.'], 404);
        }

        $canManage = (bool) $request->user()?->hasPermission('intranet.manage');

        return $this->buildEditorResponse($request, [
            'kind' => 'intranet_document',
            'document_id' => $document->id,
            'client_id' => null,
            'file_path' => $document->file_path,
            'file_name' => $document->file_name ?: basename($document->file_path),
            'title' => $document->title ?: ($document->file_name ?: 'Documento Intranet'),
            'ext' => $ext,
            'key_seed' => "intranet_doc_{$document->id}",
            'force_readonly' => !$canManage,
        ]);
    }

    public function serveFile(Request $request, string $token): BinaryFileResponse|JsonResponse
    {
        $secret = $this->jwtSecret();
        if ($secret === '') {
            abort(503, 'ONLYOFFICE no está configurado.');
        }

        $claims = self::decodeJwt($token, $secret);
        if (!$claims || ($claims['purpose'] ?? '') !== 'onlyoffice_file') {
            abort(403, 'Token inválido o expirado.');
        }

        // Si ONLYOFFICE envía Authorization: Bearer <jwt>, verificarlo también
        $bearer = $request->bearerToken();
        if ($bearer && !self::decodeJwt($bearer, $secret)) {
            abort(403, 'JWT de ONLYOFFICE inválido.');
        }

        $resolved = $this->resolveTargetFromClaims($claims);
        if (!$resolved || !Storage::disk('public')->exists($resolved['file_path'])) {
            abort(404, 'Archivo no encontrado.');
        }

        $absPath = Storage::disk('public')->path($resolved['file_path']);
        $ext = strtolower($resolved['ext']);
        $mime = match ($ext) {
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'odt' => 'application/vnd.oasis.opendocument.text',
            'rtf' => 'application/rtf',
            default => 'application/octet-stream',
        };

        return response()->file($absPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($resolved['file_name']) . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function callback(Request $request, string $token): JsonResponse
    {
        $secret = $this->jwtSecret();
        if ($secret === '') {
            return response()->json(['error' => 1, 'message' => 'ONLYOFFICE no configurado'], 503);
        }

        $claims = self::decodeJwt($token, $secret);
        if (!$claims || ($claims['purpose'] ?? '') !== 'onlyoffice_file') {
            return response()->json(['error' => 1, 'message' => 'Token de archivo inválido'], 403);
        }

        // Verificación JWT obligatoria enviada por ONLYOFFICE Document Server (header o body)
        $incomingJwt = $request->bearerToken() ?: (string) $request->input('token', '');
        $verifiedBody = $incomingJwt !== '' ? self::decodeJwt($incomingJwt, $secret) : null;
        if (!$verifiedBody) {
            Log::warning('ONLYOFFICE callback rechazado por JWT inválido', ['ip' => $request->ip()]);
            return response()->json(['error' => 1, 'message' => 'Firma JWT inválida'], 403);
        }

        $payload = isset($verifiedBody['payload']) && is_array($verifiedBody['payload'])
            ? $verifiedBody['payload']
            : array_merge($request->all(), $verifiedBody);

        $status = (int) ($payload['status'] ?? 0);

        // Status 2 = listo para guardar al cerrar; Status 6 = guardado forzado (Ctrl+S / autosave)
        if (!in_array($status, [2, 6], true)) {
            return response()->json(['error' => 0]);
        }

        $downloadUrl = (string) ($payload['url'] ?? '');
        if ($downloadUrl === '') {
            return response()->json(['error' => 1, 'message' => 'Callback sin URL de descarga'], 422);
        }

        $fetchUrl = $this->resolveSafeDownloadUrl($downloadUrl);
        if ($fetchUrl === null) {
            Log::warning('ONLYOFFICE callback bloqueado por host no permitido (SSRF guard)', ['url' => $downloadUrl]);
            return response()->json(['error' => 1, 'message' => 'URL de descarga no autorizada'], 403);
        }

        $resolved = $this->resolveTargetFromClaims($claims);
        if (!$resolved) {
            return response()->json(['error' => 1, 'message' => 'Documento destino no encontrado'], 404);
        }

        try {
            $resp = Http::timeout(60)->get($fetchUrl);
            if (!$resp->successful()) {
                Log::error('Error descargando archivo editado desde ONLYOFFICE', [
                    'status' => $resp->status(),
                    'url' => $fetchUrl,
                ]);
                return response()->json(['error' => 1, 'message' => 'No se pudo descargar el archivo guardado'], 502);
            }

            $bytes = $resp->body();
            if ($bytes === '' || ($resolved['ext'] === 'docx' && !str_starts_with($bytes, "PK\x03\x04"))) {
                return response()->json(['error' => 1, 'message' => 'Contenido de documento inválido'], 422);
            }

            $disk = Storage::disk('public');
            $targetPath = $resolved['file_path'];
            $newSize = strlen($bytes);

            if ($resolved['kind'] === 'document') {
                /** @var ClientDocument $doc */
                $doc = $resolved['model'];

                // Copy-on-write si otro mes del expediente comparte la misma ruta física
                $shared = ClientDocument::where('file_path', $targetPath)
                    ->where('id', '!=', $doc->id)
                    ->exists();

                if ($shared) {
                    $dir = trim(dirname($targetPath), '.');
                    $base = Str::slug(pathinfo($resolved['file_name'], PATHINFO_FILENAME)) ?: 'documento';
                    $targetPath = ($dir !== '' ? $dir . '/' : '') . $base . '_' . $doc->id . '_' . time() . '.' . $resolved['ext'];
                }

                $disk->put($targetPath, $bytes);
                $doc->update([
                    'file_path' => $targetPath,
                    'file_size' => $newSize,
                ]);

                $this->logEdit($claims, $doc->client_id, 'expediente', "Editó en Word: {$doc->title} ({$doc->file_name})");
            } elseif ($resolved['kind'] === 'intranet_document') {
                /** @var IntranetDocument $doc */
                $doc = $resolved['model'];
                $disk->put($targetPath, $bytes);
                $doc->update(['file_size' => $newSize]);
                $this->logEdit($claims, null, 'intranet', "Editó en Word (Intranet): {$doc->title} ({$doc->file_name})");
            } else {
                /** @var Client $client */
                $client = $resolved['model'];
                $bancos = is_array($client->bancos) ? $client->bancos : [];
                $bIdx = (int) $claims['bank_index'];
                $cIdx = (int) $claims['contract_index'];

                if (!isset($bancos[$bIdx]['contratos'][$cIdx])) {
                    return response()->json(['error' => 1, 'message' => 'Contrato ya no existe'], 404);
                }

                $disk->put($targetPath, $bytes);
                $bancos[$bIdx]['contratos'][$cIdx]['size'] = $newSize;
                $bancos[$bIdx]['contratos'][$cIdx]['updated_at'] = now()->toDateTimeString();
                $client->update(['bancos' => $bancos]);

                $this->logEdit($claims, $client->id, 'contratos', "Editó contrato Word: {$resolved['file_name']}");
            }

            return response()->json(['error' => 0]);
        } catch (\Throwable $e) {
            Log::error('Excepción guardando documento desde ONLYOFFICE', [
                'error' => $e->getMessage(),
                'claims' => $claims,
            ]);
            return response()->json(['error' => 1, 'message' => 'Error interno al guardar'], 500);
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function buildEditorResponse(Request $request, array $meta): JsonResponse
    {
        $publicUrl = (string) config('services.onlyoffice.url', '');
        $secret = $this->jwtSecret();

        if ($publicUrl === '' || $secret === '') {
            return response()->json([
                'message' => 'ONLYOFFICE Docs no está configurado todavía en el servidor (faltan ONLYOFFICE_URL y ONLYOFFICE_JWT_SECRET en .env).',
            ], 503);
        }

        $user = $request->user();
        $absPath = Storage::disk('public')->path($meta['file_path']);
        $mtime = @filemtime($absPath) ?: time();
        $size = @filesize($absPath) ?: 0;
        $docKey = substr(sha1("{$meta['key_seed']}_{$mtime}_{$size}"), 0, 20);

        $fileToken = self::encodeJwt([
            'purpose' => 'onlyoffice_file',
            'kind' => $meta['kind'],
            'document_id' => $meta['document_id'] ?? null,
            'client_id' => $meta['client_id'],
            'bank_index' => $meta['bank_index'] ?? null,
            'contract_index' => $meta['contract_index'] ?? null,
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Usuario',
            'exp' => time() + self::TOKEN_TTL_SECONDS,
        ], $secret);

        $appUrl = rtrim((string) (config('services.onlyoffice.app_url') ?: $request->getSchemeAndHttpHost()), '/');
        $canEdit = empty($meta['force_readonly']) && in_array($meta['ext'], self::EDITABLE_EXTENSIONS, true);
        $uiTheme = $request->query('theme') === 'dark' ? 'theme-dark' : 'theme-classic-light';
        $deviceType = $request->query('device') === 'mobile' ? 'mobile' : 'desktop';

        $config = [
            'type' => $deviceType,
            'documentType' => 'word',
            'document' => [
                'fileType' => $meta['ext'],
                'key' => $docKey,
                'title' => $meta['file_name'],
                'url' => "{$appUrl}/onlyoffice/file/{$fileToken}",
                'permissions' => [
                    'download' => true,
                    'edit' => $canEdit,
                    'print' => true,
                    'review' => $canEdit,
                ],
            ],
            'editorConfig' => [
                'callbackUrl' => "{$appUrl}/onlyoffice/callback/{$fileToken}",
                'lang' => 'es',
                'region' => 'es-MX',
                'mode' => $canEdit ? 'edit' : 'view',
                'user' => [
                    'id' => (string) ($user?->id ?? '0'),
                    'name' => (string) ($user?->name ?? 'Usuario CINSDEI'),
                ],
                'customization' => [
                    'autosave' => true,
                    'forcesave' => true,
                    'compactHeader' => true,
                    'compactToolbar' => false,
                    'toolbarHideFileName' => true,
                    'hideRightMenu' => true,
                    'help' => false,
                    'feedback' => false,
                    'about' => false,
                    'zoom' => -1,
                    'uiTheme' => $uiTheme,
                ],
            ],
        ];

        $config['token'] = self::encodeJwt($config, $secret);

        return response()->json([
            'editorScriptUrl' => "{$publicUrl}/web-apps/apps/api/documents/api.js",
            'title' => $meta['title'],
            'fileName' => $meta['file_name'],
            'canEdit' => $canEdit,
            'config' => $config,
        ]);
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return array<string, mixed>|null
     */
    private function resolveTargetFromClaims(array $claims): ?array
    {
        if (($claims['kind'] ?? '') === 'document' && !empty($claims['document_id'])) {
            $doc = ClientDocument::find((int) $claims['document_id']);
            if (!$doc || !$doc->file_path) {
                return null;
            }
            $ext = strtolower((string) ($doc->file_extension ?: pathinfo((string) $doc->file_name, PATHINFO_EXTENSION)));
            return [
                'kind' => 'document',
                'model' => $doc,
                'file_path' => $doc->file_path,
                'file_name' => $doc->file_name ?: basename($doc->file_path),
                'ext' => $ext,
            ];
        }

        if (($claims['kind'] ?? '') === 'intranet_document' && !empty($claims['document_id'])) {
            $doc = IntranetDocument::find((int) $claims['document_id']);
            if (!$doc || !$doc->file_path) {
                return null;
            }
            $ext = strtolower((string) ($doc->file_extension ?: pathinfo((string) $doc->file_name, PATHINFO_EXTENSION)));
            return [
                'kind' => 'intranet_document',
                'model' => $doc,
                'file_path' => $doc->file_path,
                'file_name' => $doc->file_name ?: basename($doc->file_path),
                'ext' => $ext,
            ];
        }

        if (($claims['kind'] ?? '') === 'contract' && !empty($claims['client_id'])) {
            $client = Client::find((int) $claims['client_id']);
            $bIdx = (int) ($claims['bank_index'] ?? -1);
            $cIdx = (int) ($claims['contract_index'] ?? -1);
            $contrato = is_array($client?->bancos) ? ($client->bancos[$bIdx]['contratos'][$cIdx] ?? null) : null;
            if (!$client || !is_array($contrato) || empty($contrato['path'])) {
                return null;
            }
            $ext = strtolower((string) ($contrato['ext'] ?? pathinfo((string) ($contrato['name'] ?? $contrato['path']), PATHINFO_EXTENSION)));
            return [
                'kind' => 'contract',
                'model' => $client,
                'file_path' => $contrato['path'],
                'file_name' => $contrato['name'] ?? basename((string) $contrato['path']),
                'ext' => $ext,
            ];
        }

        return null;
    }

    /**
     * Valida que la URL de descarga del callback pertenezca exclusivamente a nuestro servidor ONLYOFFICE
     * y la reescribe a ONLYOFFICE_INTERNAL_URL (loopback local) si está configurada.
     */
    private function resolveSafeDownloadUrl(string $downloadUrl): ?string
    {
        $parsed = parse_url($downloadUrl);
        if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
            return null;
        }
        if (!in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return null;
        }

        $publicBase = (string) config('services.onlyoffice.url', '');
        $internalBase = (string) config('services.onlyoffice.internal_url', '');

        $allowedHosts = [];
        foreach ([$publicBase, $internalBase] as $base) {
            if ($base !== '' && ($h = parse_url($base, PHP_URL_HOST))) {
                $allowedHosts[] = strtolower($h);
            }
        }

        if (!in_array(strtolower($parsed['host']), $allowedHosts, true)) {
            return null;
        }

        if ($internalBase !== '' && $publicBase !== '' && str_starts_with($downloadUrl, $publicBase)) {
            return $internalBase . substr($downloadUrl, strlen($publicBase));
        }

        return $downloadUrl;
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function logEdit(array $claims, ?int $clientId, string $module, string $description): void
    {
        try {
            ActivityLog::create([
                'user_id' => !empty($claims['user_id']) ? (int) $claims['user_id'] : null,
                'user_name' => (string) ($claims['user_name'] ?? 'ONLYOFFICE'),
                'client_id' => $clientId,
                'module' => $module,
                'action' => 'update',
                'description' => $description,
                'details' => ['editor' => 'onlyoffice'],
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('No se pudo registrar edición ONLYOFFICE en ActivityLog', ['error' => $e->getMessage()]);
        }
    }

    private function jwtSecret(): string
    {
        return (string) config('services.onlyoffice.jwt_secret', '');
    }

    /**
     * Codificación HS256 JWT nativa sin dependencias externas.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function encodeJwt(array $payload, string $secret): string
    {
        $header = self::base64UrlEncode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
        $body = self::base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $sig = self::base64UrlEncode(hash_hmac('sha256', "{$header}.{$body}", $secret, true));

        return "{$header}.{$body}.{$sig}";
    }

    /**
     * Decodificación y verificación estricta HS256 JWT.
     *
     * @return array<string, mixed>|null
     */
    public static function decodeJwt(string $jwt, string $secret): ?array
    {
        $parts = explode('.', trim($jwt));
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $bodyB64, $sigB64] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "{$headerB64}.{$bodyB64}", $secret, true));
        if (!hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $header = json_decode(self::base64UrlDecode($headerB64), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($bodyB64), true);
        if (!is_array($payload)) {
            return null;
        }

        if (isset($payload['exp']) && is_numeric($payload['exp']) && (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $pad = (4 - (strlen($data) % 4)) % 4;
        return (string) base64_decode(strtr($data . str_repeat('=', $pad), '-_', '+/'), true);
    }
}
