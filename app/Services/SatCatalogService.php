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
        if (!$db) return [];

        // Normalizamos la búsqueda para ignorar acentos en SQLite
        $normalizedText = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(texto), 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u')";
        
        $sql = "SELECT id, texto FROM cfdi_40_productos_servicios 
                WHERE id LIKE :q1 OR $normalizedText LIKE :q2 
                ORDER BY id ASC LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($sql);
        $normalizedQuery = $this->normalizeQuery($query);
        $stmt->execute(['q1' => "%$query%", 'q2' => "%$normalizedQuery%"]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function searchUnidades(?string $query = '', int $page = 1)
    {
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $query = $query ?? '';
        $db = $this->getDb();
        if (!$db) return [];
        
        $normalizedText = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(texto), 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u')";
        
        $sql = "SELECT id, texto FROM cfdi_40_claves_unidades 
                WHERE id LIKE :q1 OR $normalizedText LIKE :q2 
                ORDER BY id ASC LIMIT $limit OFFSET $offset";
        
        $stmt = $db->prepare($sql);
        $normalizedQuery = $this->normalizeQuery($query);
        $stmt->execute(['q1' => "%$query%", 'q2' => "%$normalizedQuery%"]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getRegimenes()
    {
        return Cache::remember('sat_regimenes', now()->addDay(), function () {
            $db = $this->getDb();
            if (!$db) return [];
            $sql = "SELECT id, texto FROM cfdi_40_regimenes_fiscales ORDER BY id ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        });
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
        return Cache::remember('sat_metodos_pago', now()->addDay(), function () {
            $db = $this->getDb();
            if (!$db) return [];
            $sql = "SELECT id, texto FROM cfdi_40_metodos_pago ORDER BY id ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        });
    }

    public function getFormasPago()
    {
        return Cache::remember('sat_formas_pago', now()->addDay(), function () {
            $db = $this->getDb();
            if (!$db) return [];
            $sql = "SELECT id, texto FROM cfdi_40_formas_pago ORDER BY id ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        });
    }

    public function getUsosCfdi()
    {
        return Cache::remember('sat_usos_cfdi', now()->addDay(), function () {
            $db = $this->getDb();
            if (!$db) return [];
            $sql = "SELECT id, texto FROM cfdi_40_usos_cfdi ORDER BY id ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        });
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
