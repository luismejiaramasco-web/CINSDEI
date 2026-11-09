<?php

namespace App\Services;

use PhpCfdi\SatCatalogos\SatCatalogos;
use PhpCfdi\SatCatalogos\Repository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SatCatalogService
{
    protected ?SatCatalogos $satCatalogos = null;

    private ?\PDO $db = null;

    public function __construct()
    {
        $dbPath = storage_path('app/phpcfdi/catalogs.db');
        
        if (file_exists($dbPath)) {
            try {
                $this->db = new \PDO("sqlite:$dbPath");
                $repository = new Repository($this->db);
                $this->satCatalogos = new SatCatalogos($repository);
            } catch (\Exception $e) {
                Log::error("Error al inicializar Catálogos SAT: " . $e->getMessage());
            }
        }
    }

    private function getDb()
    {
        if (!$this->db) {
            $dbPath = storage_path('app/phpcfdi/catalogs.db');
            if (file_exists($dbPath)) {
                try {
                    $this->db = new \PDO("sqlite:$dbPath");
                } catch (\Throwable $e) {
                    $this->db = null;
                }
            }
        }
        return $this->db;
    }

    public function searchProdServ(?string $query = '', int $page = 1)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $query = $query ?? '';
        $db = $this->getDb();

        if ($db) {
            try {
                // Normalizamos la búsqueda para ignorar acentos en SQLite
                $normalizedText = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(texto), 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u')";
                
                $sql = "SELECT id, texto FROM cfdi_40_productos_servicios 
                        WHERE id LIKE :q1 OR $normalizedText LIKE :q2 
                        ORDER BY id ASC LIMIT $limit OFFSET $offset";
                
                $stmt = $db->prepare($sql);
                $normalizedQuery = $this->normalizeQuery($query);
                $stmt->execute(['q1' => "%$query%", 'q2' => "%$normalizedQuery%"]);
                $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                if (!empty($results)) return $results;
            } catch (\Throwable $e) {
                Log::warning("Error en búsqueda SQLite prod/serv: " . $e->getMessage());
            }
        }

        // Fallback con productos y servicios comunes de tecnología, comercio y servicios
        $defaultProdServ = [
            ['id' => '01010101', 'texto' => 'No existe en el catálogo'],
            ['id' => '81111500', 'texto' => 'Servicios de ingeniería de software o diseño y desarrollo'],
            ['id' => '81111800', 'texto' => 'Servicios de administración de sistemas y soporte técnico'],
            ['id' => '81112100', 'texto' => 'Servicios de consultoría de tecnología de la información'],
            ['id' => '81112200', 'texto' => 'Mantenimiento y soporte de software'],
            ['id' => '81112000', 'texto' => 'Servicios de respaldo y almacenamiento de datos'],
            ['id' => '80141600', 'texto' => 'Actividades de ventas y comercialización'],
            ['id' => '80101500', 'texto' => 'Servicios de consultoría de gestión empresarial'],
            ['id' => '72101500', 'texto' => 'Servicios de mantenimiento y reparación de instalaciones'],
            ['id' => '43211500', 'texto' => 'Computadores'],
            ['id' => '43211503', 'texto' => 'Computadores portátiles (Laptops)'],
            ['id' => '43211507', 'texto' => 'Computadores de escritorio (Desktop)'],
            ['id' => '43201800', 'texto' => 'Dispositivos de almacenamiento de computadores'],
            ['id' => '43222600', 'texto' => 'Equipos de redes y telecomunicaciones'],
            ['id' => '43231500', 'texto' => 'Software de finanzas y contabilidad'],
            ['id' => '43232400', 'texto' => 'Software de desarrollo y programación'],
            ['id' => '84111500', 'texto' => 'Servicios de contabilidad y facturación'],
        ];

        $q = $this->normalizeQuery($query);
        if (empty($q)) return array_slice($defaultProdServ, 0, 20);

        $filtered = array_values(array_filter($defaultProdServ, function($p) use ($q) {
            $normTexto = $this->normalizeQuery($p['texto']);
            $normId = strtolower($p['id']);
            return str_contains($normId, $q) || str_contains($normTexto, $q);
        }));

        // Si el usuario escribe una clave numérica de 6 u 8 dígitos, permitir seleccionarla
        if (empty($filtered) && preg_match('/^\d{6,8}$/', trim($query))) {
            $code = trim($query);
            return [
                ['id' => $code, 'texto' => "Clave SAT personalizada ({$code})"]
            ];
        }

        return $filtered;
    }

    public function searchUnidades(?string $query = '', int $page = 1)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $query = $query ?? '';
        $db = $this->getDb();

        if ($db) {
            try {
                $normalizedText = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(texto), 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u')";
                
                $sql = "SELECT id, texto FROM cfdi_40_claves_unidades 
                        WHERE id LIKE :q1 OR $normalizedText LIKE :q2 
                        ORDER BY id ASC LIMIT $limit OFFSET $offset";
                
                $stmt = $db->prepare($sql);
                $normalizedQuery = $this->normalizeQuery($query);
                $stmt->execute(['q1' => "%$query%", 'q2' => "%$normalizedQuery%"]);
                $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                if (!empty($results)) return $results;
            } catch (\Throwable $e) {
                Log::warning("Error en búsqueda SQLite unidades: " . $e->getMessage());
            }
        }

        // Fallback con unidades estándar del SAT
        $defaultUnidades = [
            ['id' => 'H87', 'texto' => 'Pieza'],
            ['id' => 'E48', 'texto' => 'Unidad de servicio'],
            ['id' => 'ACT', 'texto' => 'Actividad'],
            ['id' => 'KGM', 'texto' => 'Kilogramo'],
            ['id' => 'GRM', 'texto' => 'Gramo'],
            ['id' => 'MTR', 'texto' => 'Metro'],
            ['id' => 'LM', 'texto' => 'Metro lineal'],
            ['id' => 'MTK', 'texto' => 'Metro cuadrado'],
            ['id' => 'MTQ', 'texto' => 'Metro cúbico'],
            ['id' => 'LTR', 'texto' => 'Litro'],
            ['id' => 'XBX', 'texto' => 'Caja'],
            ['id' => 'XPK', 'texto' => 'Paquete'],
            ['id' => 'SET', 'texto' => 'Conjunto'],
            ['id' => 'DAY', 'texto' => 'Día'],
            ['id' => 'HUR', 'texto' => 'Hora'],
            ['id' => 'MON', 'texto' => 'Mes'],
            ['id' => 'ANN', 'texto' => 'Año'],
            ['id' => 'XUN', 'texto' => 'Unidad'],
            ['id' => 'ZZ', 'texto' => 'Mutuamente definido'],
        ];

        $q = $this->normalizeQuery($query);
        if (empty($q)) return array_slice($defaultUnidades, 0, 20);

        return array_values(array_filter($defaultUnidades, function($u) use ($q) {
            $normTexto = $this->normalizeQuery($u['texto']);
            $normId = strtolower($u['id']);
            return str_contains($normId, $q) || str_contains($normTexto, $q);
        }));
    }

    public function getRegimenes()
    {
        $defaultRegimenes = [
            ['id' => '601', 'texto' => 'General de Ley Personas Morales'],
            ['id' => '603', 'texto' => 'Personas Morales con Fines no Lucrativos'],
            ['id' => '605', 'texto' => 'Sueldos y Salarios e Ingresos Asimilados a Salarios'],
            ['id' => '606', 'texto' => 'Arrendamiento'],
            ['id' => '607', 'texto' => 'Régimen de Enajenación o Adquisición de Bienes'],
            ['id' => '608', 'texto' => 'Demás ingresos'],
            ['id' => '610', 'texto' => 'Residentes en el Extranjero sin Establecimiento Permanente en México'],
            ['id' => '611', 'texto' => 'Ingresos por Dividendos (socios y accionistas)'],
            ['id' => '612', 'texto' => 'Personas Físicas con Actividades Empresariales y Profesionales'],
            ['id' => '614', 'texto' => 'Ingresos por intereses'],
            ['id' => '615', 'texto' => 'Régimen de los ingresos por obtención de premios'],
            ['id' => '616', 'texto' => 'Sin obligaciones fiscales'],
            ['id' => '620', 'texto' => 'Sociedades Cooperativas de Producción que optan por diferir sus ingresos'],
            ['id' => '621', 'texto' => 'Incorporación Fiscal'],
            ['id' => '622', 'texto' => 'Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras'],
            ['id' => '623', 'texto' => 'Opcional para Grupos de Sociedades'],
            ['id' => '624', 'texto' => 'Coordinados'],
            ['id' => '625', 'texto' => 'Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas'],
            ['id' => '626', 'texto' => 'Régimen Simplificado de Confianza (RESICO)'],
        ];

        try {
            $regimenes = Cache::remember('sat_regimenes', now()->addDay(), function () use ($defaultRegimenes) {
                $db = $this->getDb();
                if (!$db) return $defaultRegimenes;
                $sql = "SELECT id, texto FROM cfdi_40_regimenes_fiscales ORDER BY id ASC";
                $stmt = $db->prepare($sql);
                $stmt->execute();
                return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: $defaultRegimenes;
            });
            return !empty($regimenes) ? $regimenes : $defaultRegimenes;
        } catch (\Throwable $e) {
            return $defaultRegimenes;
        }
    }

    public function getMonedas()
    {
        // shortcut: fallback con divisas estándar si SQLite no está disponible o cache está vacía, instalar php-sqlite3 para catálogo dinámico
        $defaultMonedas = [
            ['id' => 'MXN', 'texto' => 'Peso Mexicano'],
            ['id' => 'USD', 'texto' => 'Dólar americano'],
            ['id' => 'EUR', 'texto' => 'Euro'],
        ];

        try {
            $monedas = Cache::remember('sat_monedas', now()->addDay(), function () use ($defaultMonedas) {
                $db = $this->getDb();
                if (!$db) return $defaultMonedas;
                $sql = "SELECT id, texto FROM cfdi_40_monedas WHERE id IN ('MXN', 'USD', 'EUR') ORDER BY id ASC";
                $stmt = $db->prepare($sql);
                $stmt->execute();
                return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: $defaultMonedas;
            });

            return !empty($monedas) ? $monedas : $defaultMonedas;
        } catch (\Throwable $e) {
            return $defaultMonedas;
        }
    }

    public function getMetodosPago()
    {
        $default = [
            ['id' => 'PUE', 'texto' => 'Pago en una sola exhibición'],
            ['id' => 'PPD', 'texto' => 'Pago en parcialidades o diferido'],
        ];

        try {
            $metodos = Cache::remember('sat_metodos_pago', now()->addDay(), function () use ($default) {
                $db = $this->getDb();
                if (!$db) return $default;
                $sql = "SELECT id, texto FROM cfdi_40_metodos_pago ORDER BY id ASC";
                $stmt = $db->prepare($sql);
                $stmt->execute();
                return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: $default;
            });
            return !empty($metodos) ? $metodos : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public function getFormasPago()
    {
        $default = [
            ['id' => '01', 'texto' => 'Efectivo'],
            ['id' => '02', 'texto' => 'Cheque nominativo'],
            ['id' => '03', 'texto' => 'Transferencia electrónica de fondos'],
            ['id' => '04', 'texto' => 'Tarjeta de crédito'],
            ['id' => '28', 'texto' => 'Tarjeta de débito'],
            ['id' => '99', 'texto' => 'Por definir'],
        ];

        try {
            $formas = Cache::remember('sat_formas_pago', now()->addDay(), function () use ($default) {
                $db = $this->getDb();
                if (!$db) return $default;
                $sql = "SELECT id, texto FROM cfdi_40_formas_pago ORDER BY id ASC";
                $stmt = $db->prepare($sql);
                $stmt->execute();
                return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: $default;
            });
            return !empty($formas) ? $formas : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public function getUsosCfdi()
    {
        $default = [
            ['id' => 'G01', 'texto' => 'Adquisición de mercancías'],
            ['id' => 'G02', 'texto' => 'Devoluciones, descuentos o bonificaciones'],
            ['id' => 'G03', 'texto' => 'Gastos en general'],
            ['id' => 'I01', 'texto' => 'Construcciones'],
            ['id' => 'I02', 'texto' => 'Mobiliario y equipo de oficina por inversiones'],
            ['id' => 'I03', 'texto' => 'Equipo de transporte'],
            ['id' => 'I04', 'texto' => 'Equipo de cómputo y accesorios'],
            ['id' => 'I08', 'texto' => 'Otra maquinaria y equipo'],
            ['id' => 'D01', 'texto' => 'Honorarios médicos, dentales y gastos hospitalarios'],
            ['id' => 'D02', 'texto' => 'Gastos médicos por incapacidad o discapacidad'],
            ['id' => 'D04', 'texto' => 'Donativos'],
            ['id' => 'D10', 'texto' => 'Pagos por servicios educativos (colegiaturas)'],
            ['id' => 'S01', 'texto' => 'Sin efectos fiscales'],
            ['id' => 'CP01', 'texto' => 'Pagos'],
            ['id' => 'CN01', 'texto' => 'Nómina'],
        ];

        try {
            $usos = Cache::remember('sat_usos_cfdi', now()->addDay(), function () use ($default) {
                $db = $this->getDb();
                if (!$db) return $default;
                $sql = "SELECT id, texto FROM cfdi_40_usos_cfdi ORDER BY id ASC";
                $stmt = $db->prepare($sql);
                $stmt->execute();
                return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: $default;
            });
            return !empty($usos) ? $usos : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private function normalizeQuery(string $query): string
    {
        $query = mb_strtolower($query, 'UTF-8');
        $replacements = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n'
        ];
        return str_replace(array_keys($replacements), array_values($replacements), $query);
    }
}
