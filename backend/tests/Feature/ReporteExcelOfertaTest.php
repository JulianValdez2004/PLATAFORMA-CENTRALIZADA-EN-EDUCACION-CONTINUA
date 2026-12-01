<?php

namespace Tests\Feature;

use App\Models\Administrador;
use App\Models\Aspirante;
use App\Models\CategoriaOferta;
use App\Models\Docente;
use App\Models\Inscripcion;
use App\Models\LiquidacionInscripcion;
use App\Models\OfertaAcademica;
use App\Models\PeriodoAcademico;
use App\Models\Rol;
use App\Models\TipoAspirante;
use App\Models\TipoDocumentoIdentidad;
use App\Models\TipoInscripcion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReporteExcelOfertaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_ofertas_academicas', 'oferta_academica_id'), coalesce(max(oferta_academica_id), 1)) FROM tbl_ofertas_academicas;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_inscripciones', 'inscripcion_id'), coalesce(max(inscripcion_id), 1)) FROM tbl_inscripciones;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_liquidaciones_inscripcion', 'liquidacion_id'), coalesce(max(liquidacion_id), 1)) FROM tbl_liquidaciones_inscripcion;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_cuotas_inscripcion', 'cuota_id'), coalesce(max(cuota_id), 1)) FROM tbl_cuotas_inscripcion;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_docentes', 'docente_id'), coalesce(max(docente_id), 1)) FROM tbl_docentes;");
            \Illuminate\Support\Facades\DB::statement("SELECT setval(pg_get_serial_sequence('tbl_categorias_ofertas', 'categoria_id'), coalesce(max(categoria_id), 1)) FROM tbl_categorias_ofertas;");
        }
    }

    private function crearAdmin(): Usuario
    {
        $rolAdmin = Rol::where('nombre', 'superadmin')->orWhere('nombre', 'administrador')->first()
            ?? Rol::firstOrCreate(['nombre' => 'superadmin']);
        $random = Str::random(6);

        $usuario = Usuario::create([
            'rol_id' => $rolAdmin->rol_id,
            'nombre_usuario' => "admin.excel.{$random}",
            'correo' => "admin.excel.{$random}@correounivalle.edu.co",
            'password_hash' => Hash::make('AdminPass123*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        Administrador::create([
            'usuario_id' => $usuario->usuario_id,
            'nombres' => 'Admin',
            'apellidos' => 'Excel',
            'telefono' => '3151234567',
            'cargo' => 'Coordinador',
            'creado_en' => now(),
        ]);

        return $usuario;
    }

    public function test_usuario_no_autenticado_no_puede_exportar_excel(): void
    {
        $response = $this->getJson('/api/admin/ofertas/9999/exportar-excel');
        $response->assertStatus(401);
    }

    public function test_admin_puede_exportar_reporte_excel_completo(): void
    {
        $admin = $this->crearAdmin();

        $cat = CategoriaOferta::first() ?: CategoriaOferta::create(['nombre' => 'Diplomados']);
        $tipo = TipoInscripcion::firstOrCreate(['nombre' => 'Tecnología']);
        $periodo = PeriodoAcademico::firstOrCreate(
            ['anio' => 2026, 'periodo' => 1],
            ['activo' => true]
        );

        $oferta = OfertaAcademica::create([
            'nombre' => 'Diplomado en Inteligencia Artificial y Big Data',
            'categoria_id' => $cat->categoria_id,
            'tipo_inscripcion_id' => $tipo->tipo_inscripcion_id,
            'periodo_academico_id' => $periodo->periodo_academico_id,
            'modalidad' => 'Virtual',
            'intensidad_horaria' => 120,
            'cupo_maximo' => 40,
            'minimo_inscritos' => 15,
            'precio_base' => 1500000,
            'recaudacion_minima' => 22500000,
            'permite_cuotas' => true,
            'max_cuotas' => 3,
            'estado_oferta_id' => 1,
            'fecha_apertura' => '2026-01-15',
            'fecha_cierre_inscripciones' => '2026-02-28',
            'fecha_inicio' => '2026-03-10',
            'fecha_fin' => '2026-06-30',
        ]);

        // Asignar docente
        $docente = Docente::first() ?: Docente::create([
            'numero_documento' => '99887766',
            'nombres_apellidos' => 'Dr. Alan Turing Univalle',
            'telefono' => '3158889900',
            'valor_hora_base' => 60000,
            'correo' => 'alan.turing@correounivalle.edu.co',
            'activo' => true,
        ]);
        $oferta->docentes()->attach($docente->docente_id, [
            'area_materia' => 'Machine Learning Avanzado',
            'horas_asignadas' => 120,
            'valor_hora' => 60000,
            'valor_honorarios' => 7200000,
        ]);

        // Asignar gasto
        $oferta->gastos()->create([
            'concepto' => 'Licencias de Software Cloud y Laboratorios',
            'valor' => 1800000,
            'observaciones' => 'Plataforma de computación GPU',
        ]);

        // Crear aspirante con inscripción y liquidación en cuotas
        $rolAspirante = Rol::firstOrCreate(['nombre' => 'aspirante'], ['descripcion' => 'Aspirante']);
        $tipoAsp = TipoAspirante::first() ?: TipoAspirante::create(['nombre' => 'Estudiante Activo Univalle']);
        $tipoDoc = TipoDocumentoIdentidad::first() ?: TipoDocumentoIdentidad::create(['nombre' => 'Cédula de Ciudadanía', 'codigo' => 'CC']);
        
        $random = Str::random(5);
        $userAsp = Usuario::create([
            'rol_id' => $rolAspirante->rol_id,
            'nombre_usuario' => "aspirante.test.{$random}",
            'correo' => "maria.rodriguez.{$random}@correounivalle.edu.co",
            'password_hash' => Hash::make('AspirantePass123*'),
            'estado_cuenta' => 'activo',
            'creado_en' => now(),
        ]);

        $aspirante = Aspirante::create([
            'usuario_id' => $userAsp->usuario_id,
            'tipo_aspirante_id' => $tipoAsp->tipo_aspirante_id,
            'tipo_documento_id' => $tipoDoc->tipo_documento_id,
            'numero_documento' => '1144' . rand(100000, 999999),
            'nombres' => 'María Camila',
            'apellidos' => 'Rodríguez Valle',
            'fecha_nacimiento' => '1998-05-15',
            'ciudad' => 'Palmira',
            'genero' => 'Femenino',
        ]);

        $inscripcion = Inscripcion::create([
            'aspirante_id' => $aspirante->aspirante_id,
            'oferta_academica_id' => $oferta->oferta_academica_id,
            'codigo_inscripcion' => 'INS-2026-XLS-' . $random,
            'estado_inscripcion' => 'aprobada',
            'fecha_inscripcion' => now()->toDateString(),
        ]);

        // Liquidación con 20% descuento y 3 cuotas
        $liq = LiquidacionInscripcion::create([
            'inscripcion_id' => $inscripcion->inscripcion_id,
            'valor_base' => 1500000,
            'porcentaje_aplicado' => 20,
            'valor_descuento' => 300000,
            'total_a_pagar' => 1200000,
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 3,
        ]);

        // Cuota 1 pagada
        $liq->cuotas()->create([
            'numero_cuota' => 1,
            'valor_esperado' => 400000,
            'valor_confirmado' => 400000,
            'estado_pago' => 'pagada',
            'fecha_vencimiento' => now()->toDateString(),
            'confirmado_en' => now(),
        ]);

        // Cuota 2 pendiente
        $liq->cuotas()->create([
            'numero_cuota' => 2,
            'valor_esperado' => 400000,
            'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->addDays(30)->toDateString(),
        ]);

        // Cuota 3 pendiente
        $liq->cuotas()->create([
            'numero_cuota' => 3,
            'valor_esperado' => 400000,
            'estado_pago' => 'pendiente',
            'fecha_vencimiento' => now()->addDays(60)->toDateString(),
        ]);

        // Petición de descarga autenticada con Sanctum
        Sanctum::actingAs($admin);

        $response = $this->get("/api/admin/ofertas/{$oferta->oferta_academica_id}/exportar-excel");

        $response->assertStatus(200);
        $this->assertEquals(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type')
        );
        $this->assertStringContainsString('attachment; filename="Reporte_SIA_', $response->headers->get('Content-Disposition'));

        // Validar que el binario generado sea un Excel válido con las 3 hojas esperadas
        $tempFile = tempnam(sys_get_temp_dir(), 'test_excel_') . '.xlsx';
        file_put_contents($tempFile, $response->streamedContent());

        $spreadsheet = IOFactory::load($tempFile);
        $this->assertCount(3, $spreadsheet->getSheetNames());
        $this->assertEquals('Resumen y Viabilidad', $spreadsheet->getSheetNames()[0]);
        $this->assertEquals('Aspirantes y Liquidación', $spreadsheet->getSheetNames()[1]);
        $this->assertEquals('Control de Cuotas', $spreadsheet->getSheetNames()[2]);

        // Verificar datos en Hoja 1
        $sheet1 = $spreadsheet->getSheet(0);
        $this->assertEquals('UNIVERSIDAD DEL VALLE — SECCIONAL PALMIRA', $sheet1->getCell('A1')->getValue());

        // Verificar datos en Hoja 2
        $sheet2 = $spreadsheet->getSheet(1);
        $this->assertEquals('María Camila Rodríguez Valle', $sheet2->getCell('E5')->getValue());
        $this->assertEquals(1200000, $sheet2->getCell('N5')->getValue()); // Total liquidado

        // Verificar datos en Hoja 3
        $sheet3 = $spreadsheet->getSheet(2);
        $this->assertEquals('Cuota 1 de 3', $sheet3->getCell('E5')->getValue());
        $this->assertEquals('PAGADA', $sheet3->getCell('H5')->getValue());

        @unlink($tempFile);
    }
}
