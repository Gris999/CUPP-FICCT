<?php

namespace App\Support;

use App\Models\Docente;
use App\Models\GestionAcademica;
use App\Models\ImportacionUsuario;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BulkUserImportService
{
    public function __construct(
        private readonly SpreadsheetService $spreadsheet,
        private readonly BitacoraService $bitacora
    ) {}

    public function import(UploadedFile $file, ?GestionAcademica $gestion, User $actor, ?\Illuminate\Http\Request $request = null): ImportacionUsuario
    {
        $rows = $this->spreadsheet->rowsFromUpload($file);
        $headers = array_map(fn ($header) => Str::slug(trim((string) $header), '_'), array_shift($rows) ?? []);

        $importacion = ImportacionUsuario::create([
            'gestion_academica_id' => $gestion?->id,
            'subido_por' => $actor->id,
            'archivo_nombre' => $file->getClientOriginalName(),
            'archivo_ruta' => $file->store('importaciones/usuarios'),
            'formato' => strtolower($file->getClientOriginalExtension()),
            'estado' => 'PROCESADO',
            'total_filas' => count($rows),
            'fecha_procesamiento' => now(),
        ]);

        $stats = ['validas' => 0, 'creadas' => 0, 'omitidas' => 0, 'errores' => 0];

        DB::transaction(function () use ($rows, $headers, $importacion, &$stats): void {
            foreach ($rows as $index => $row) {
                $data = $this->normalizeRow($headers, $row);
                $result = $this->processRow($data);

                $stats[$result['bucket']]++;
                if ($result['estado'] !== 'ERROR') {
                    $stats['validas']++;
                }

                $importacion->detalles()->create([
                    'fila' => $index + 2,
                    'email' => $data['email'] ?? null,
                    'rol' => $data['rol'] ?? null,
                    'estado' => $result['estado'],
                    'mensaje' => $result['mensaje'],
                    'datos' => $data,
                ]);
            }

            $importacion->update([
                'total_validas' => $stats['validas'],
                'total_creadas' => $stats['creadas'],
                'total_omitidas' => $stats['omitidas'],
                'total_errores' => $stats['errores'],
                'resumen_error' => $stats['errores'] > 0 ? 'Existen filas con errores. Revisa el detalle de la importacion.' : null,
            ]);
        });

        $this->bitacora->log(
            $actor,
            'IMPORTAR_USUARIOS',
            'Autenticacion y Administracion',
            "Importacion {$importacion->id}: {$stats['creadas']} usuarios creados.",
            ImportacionUsuario::class,
            $importacion->id,
            $stats,
            $request
        );

        return $importacion->fresh('detalles');
    }

    private function normalizeRow(array $headers, array $row): array
    {
        $data = [];

        foreach ($headers as $index => $header) {
            $data[$header] = trim((string) ($row[$index] ?? ''));
        }

        return $data;
    }

    private function processRow(array $data): array
    {
        foreach (['name', 'apellidos', 'email', 'documento_identidad', 'telefono', 'direccion', 'rol'] as $field) {
            if (blank($data[$field] ?? null)) {
                return ['estado' => 'ERROR', 'bucket' => 'errores', 'mensaje' => "Falta el campo {$field}."];
            }
        }

        if (User::query()->where('email', $data['email'])->exists()) {
            return ['estado' => 'OMITIDO', 'bucket' => 'omitidas', 'mensaje' => 'El correo ya existe.'];
        }

        $rol = Rol::query()
            ->whereRaw('LOWER(nombre) = ?', [Str::lower($data['rol'])])
            ->first();

        if (! $rol) {
            return ['estado' => 'ERROR', 'bucket' => 'errores', 'mensaje' => 'Rol no reconocido.'];
        }

        $password = filled($data['password'] ?? null) ? $data['password'] : Str::password(12);

        $user = User::create([
            'name' => $data['name'],
            'apellidos' => $data['apellidos'],
            'email' => $data['email'],
            'telefono' => $data['telefono'],
            'documento_identidad' => $data['documento_identidad'],
            'direccion' => $data['direccion'],
            'rol_id' => $rol->id,
            'activo' => ! in_array(Str::lower($data['activo'] ?? '1'), ['0', 'false', 'no', 'inactivo'], true),
            'password' => Hash::make($password),
        ]);

        if ($rol->nombre === 'Docente') {
            Docente::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'codigo_docente' => 'DOC-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'especialidad' => $data['especialidad'] ?? '',
                    'estado' => 'HABILITADO',
                    'observaciones' => 'Creado por importacion masiva.',
                ]
            );
        }

        return ['estado' => 'CREADO', 'bucket' => 'creadas', 'mensaje' => 'Usuario creado correctamente.'];
    }
}
