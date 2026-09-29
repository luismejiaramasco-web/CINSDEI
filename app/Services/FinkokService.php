<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use SoapClient;
use SoapFault;

class FinkokService
{
    protected string $username;
    protected string $password;
    protected string $environment;

    public function __construct()
    {
        $this->username = (string)(config('services.finkok.username') ?? '');
        $this->password = (string)(config('services.finkok.password') ?? '');
        $this->environment = (string)(config('services.finkok.environment') ?? 'sandbox');
    }

    /**
     * Obtiene la URL del WSDL según el entorno y servicio.
     */
    protected function getWsdlUrl(string $service = 'quick_stamp'): string
    {
        // Finkok utiliza facturacion.finkok.com tanto para sandbox como para producción
        // la diferenciación de timbrado real se define por la cuenta o endpoint
        return "https://facturacion.finkok.com/servicios/soap/{$service}.wsdl";
    }

    /**
     * Timbra un XML CFDI 4.0 previamente sellado.
     *
     * @param string $xmlContent Contenido del XML sellado
     * @return array Array con ['success' => bool, 'data' => [...], 'error' => string|null]
     */
    public function stamp(string $xmlContent): array
    {
        if (empty($this->username) || empty($this->password)) {
            return [
                'success' => false,
                'error' => 'Credenciales de Finkok no configuradas. Por favor configure FINKOK_USERNAME y FINKOK_PASSWORD en su archivo .env.',
                'data' => null,
            ];
        }

        try {
            $wsdl = $this->getWsdlUrl('quick_stamp');
            
            $options = [
                'trace' => true,
                'exceptions' => true,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'connection_timeout' => 30,
            ];

            $soapClient = new SoapClient($wsdl, $options);

            $params = [
                'xml' => $xmlContent,
                'username' => $this->username,
                'password' => $this->password,
            ];

            $response = $soapClient->quick_stamp($params);
            $result = $response->quick_stampResult ?? null;

            if (!$result) {
                return [
                    'success' => false,
                    'error' => 'No se recibió respuesta válida del PAC Finkok.',
                    'data' => null,
                ];
            }

            // Verificar si hay incidencias/errores
            if (!empty($result->Incidencias)) {
                $errorMessage = $this->parseIncidencias($result->Incidencias);
                return [
                    'success' => false,
                    'error' => $errorMessage,
                    'data' => null,
                ];
            }

            // Timbrado exitoso
            return [
                'success' => true,
                'error' => null,
                'data' => [
                    'xml' => $result->xml ?? '',
                    'uuid' => $result->UUID ?? '',
                    'fecha' => $result->Fecha ?? '',
                    'sat_seal' => $result->SatSeal ?? '',
                    'no_certificado_sat' => $result->NoCertificadoSAT ?? '',
                    'cod_estatus' => $result->CodEstatus ?? '',
                ]
            ];
        } catch (SoapFault $e) {
            Log::error('Finkok SoapFault: ' . $e->getMessage(), [
                'faultcode' => $e->faultcode ?? null,
                'faultstring' => $e->faultstring ?? null,
            ]);
            return [
                'success' => false,
                'error' => 'Error de comunicación con Finkok: ' . ($e->faultstring ?? $e->getMessage()),
                'data' => null,
            ];
        } catch (Exception $e) {
            Log::error('Finkok Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Error al procesar timbrado con Finkok: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    /**
     * Parsea las incidencias reportadas por Finkok.
     */
    protected function parseIncidencias($incidencias): string
    {
        $messages = [];

        if (isset($incidencias->Incidencia)) {
            $items = is_array($incidencias->Incidencia) ? $incidencias->Incidencia : [$incidencias->Incidencia];
            foreach ($items as $inc) {
                $code = $inc->CodigoError ?? 'Error';
                $msg = $inc->MensajeIncidencia ?? 'Incidencia no especificada';
                $extra = !empty($inc->ExtraInfo) ? " ({$inc->ExtraInfo})" : '';
                $messages[] = "[$code] $msg$extra";
            }
        }

        return !empty($messages) ? implode(' | ', $messages) : 'Error reportado por el PAC sin detalle.';
    }
}
