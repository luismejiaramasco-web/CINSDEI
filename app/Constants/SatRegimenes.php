<?php

namespace App\Constants;

class SatRegimenes
{
    /**
     * Catálogo de Regímenes Fiscales del SAT (c_RegimenFiscal)
     */
    public static function all(): array
    {
        return [
            ['id' => '601', 'texto' => 'General de Ley Personas Morales', 'tipo' => 'moral'],
            ['id' => '603', 'texto' => 'Personas Morales con Fines no Lucrativos', 'tipo' => 'moral'],
            ['id' => '605', 'texto' => 'Sueldos y Salarios e Ingresos Asimilados a Salarios', 'tipo' => 'fisica'],
            ['id' => '606', 'texto' => 'Arrendamiento', 'tipo' => 'fisica'],
            ['id' => '607', 'texto' => 'Régimen de Enajenación o Adquisición de Bienes', 'tipo' => 'fisica'],
            ['id' => '608', 'texto' => 'Demás ingresos', 'tipo' => 'fisica'],
            ['id' => '610', 'texto' => 'Residentes en el Extranjero sin Establecimiento Permanente en México', 'tipo' => 'ambos'],
            ['id' => '611', 'texto' => 'Ingresos por Dividendos (socios y accionistas)', 'tipo' => 'fisica'],
            ['id' => '612', 'texto' => 'Personas Físicas con Actividades Empresariales y Profesionales', 'tipo' => 'fisica'],
            ['id' => '614', 'texto' => 'Ingresos por intereses', 'tipo' => 'fisica'],
            ['id' => '615', 'texto' => 'Régimen de los ingresos por obtención de premios', 'tipo' => 'fisica'],
            ['id' => '616', 'texto' => 'Sin obligaciones fiscales', 'tipo' => 'fisica'],
            ['id' => '620', 'texto' => 'Sociedades Cooperativas de Producción que optan por diferir sus ingresos', 'tipo' => 'moral'],
            ['id' => '621', 'texto' => 'Incorporación Fiscal (RIF)', 'tipo' => 'fisica'],
            ['id' => '622', 'texto' => 'Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras', 'tipo' => 'ambos'],
            ['id' => '623', 'texto' => 'Opcional para Grupos de Sociedades', 'tipo' => 'moral'],
            ['id' => '624', 'texto' => 'Coordinados', 'tipo' => 'moral'],
            ['id' => '625', 'texto' => 'Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas', 'tipo' => 'fisica'],
            ['id' => '626', 'texto' => 'Régimen Simplificado de Confianza (RESICO)', 'tipo' => 'ambos'],
        ];
    }
}
