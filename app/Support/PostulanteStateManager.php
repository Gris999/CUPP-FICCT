<?php

namespace App\Support;

use App\Models\DocumentoRequisito;
use App\Models\Pago;
use App\Models\Postulante;

class PostulanteStateManager
{
    public static function sync(Postulante $postulante): void
    {
        $postulante->loadMissing([
            'inscripcion',
            'documentos.requisito',
            'pagoActual',
        ]);

        $inscripcion = $postulante->inscripcion;
        $requiredIds = DocumentoRequisito::query()
            ->where('activo', true)
            ->where('obligatorio', true)
            ->orderBy('orden')
            ->pluck('id');

        $documentos = $postulante->documentos->keyBy('documento_requisito_id');
        $requiredDocuments = $requiredIds
            ->map(fn ($id) => $documentos->get($id))
            ->filter();

        if (! $inscripcion) {
            $postulante->update([
                'estado_postulacion' => 'CUENTA_CREADA',
                'estado_inscripcion' => 'PENDIENTE',
                'estado_documentos' => 'NO_DISPONIBLE',
                'estado_pago' => 'NO_HABILITADO',
            ]);

            return;
        }

        $estadoPostulacion = 'INSCRIPCION_BORRADOR';
        $estadoInscripcion = $inscripcion->estado ?: 'BORRADOR';
        $estadoDocumentos = 'PENDIENTE';
        $estadoPago = 'NO_HABILITADO';

        $hasRequiredFiles = $requiredIds->every(function ($id) use ($documentos) {
            return filled(optional($documentos->get($id))->archivo);
        });

        $hasObservedDocuments = $requiredDocuments->contains(fn ($documento) => $documento->estado === 'OBSERVADO');
        $hasRejectedDocuments = $requiredDocuments->contains(fn ($documento) => $documento->estado === 'RECHAZADO');
        $allApprovedDocuments = $requiredIds->isNotEmpty()
            && $requiredIds->every(function ($id) use ($documentos) {
                return optional($documentos->get($id))->estado === 'APROBADO';
            });

        switch ($inscripcion->estado) {
            case 'ENVIADA':
                $estadoPostulacion = 'INSCRIPCION_ENVIADA';
                $estadoDocumentos = $hasRequiredFiles ? 'ENVIADO' : 'PENDIENTE';
                break;

            case 'OBSERVADA':
                $estadoPostulacion = 'DOCUMENTOS_OBSERVADOS';
                $estadoDocumentos = $hasRejectedDocuments ? 'RECHAZADO' : 'OBSERVADO';
                break;

            case 'APROBADA':
                $estadoPostulacion = 'DOCUMENTOS_APROBADOS';
                $estadoDocumentos = $allApprovedDocuments ? 'APROBADO' : 'ENVIADO';
                break;

            case 'RECHAZADA':
                $estadoPostulacion = 'INSCRIPCION_RECHAZADA';
                $estadoDocumentos = $hasRejectedDocuments ? 'RECHAZADO' : ($hasObservedDocuments ? 'OBSERVADO' : 'ENVIADO');
                break;

            case 'BORRADOR':
            default:
                $estadoPostulacion = 'INSCRIPCION_BORRADOR';
                $estadoDocumentos = $hasRequiredFiles ? 'ENVIADO' : 'PENDIENTE';
                break;
        }

        if ($estadoPostulacion === 'DOCUMENTOS_APROBADOS') {
            $estadoPago = self::resolvePaymentState($postulante->pagoActual);
        }

        $postulante->update([
            'estado_postulacion' => $estadoPostulacion,
            'estado_inscripcion' => $estadoInscripcion,
            'estado_documentos' => $estadoDocumentos,
            'estado_pago' => $estadoPago,
        ]);
    }

    private static function resolvePaymentState(?Pago $pago): string
    {
        if (! $pago) {
            return 'PENDIENTE';
        }

        return match ($pago->estado) {
            'ENVIADO' => 'EN_REVISION',
            'OBSERVADO' => 'OBSERVADO',
            'RECHAZADO' => 'RECHAZADO',
            'VALIDADO' => 'APROBADO',
            default => 'PENDIENTE',
        };
    }
}
