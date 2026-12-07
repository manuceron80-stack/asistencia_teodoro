<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
    h1 { font-size: 16px; margin-bottom: 2px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #999; padding: 3px 5px; text-align: left; }
    th { background: #e8eef7; }
    .alerta { background: #fde2e2; }
</style>
</head>
<body>
<h1>Escuela Primaria Teodoro R. Guerrero — Reporte de asistencia</h1>
<p>Periodo: {{ $r['rango']['desde'] }} a {{ $r['rango']['hasta'] }}</p>
<p>
    Presentes: {{ $r['totales']['presentes'] }} · Ausentes: {{ $r['totales']['ausentes'] }} ·
    Retardos: {{ $r['totales']['retardos'] }} · Justificadas: {{ $r['totales']['justificadas'] }} ·
    % presentes: {{ $r['totales']['porcentaje_presentes'] === null ? 'Sin datos' : $r['totales']['porcentaje_presentes'].'%' }}
</p>
<table>
    <thead>
    <tr><th>Grupo</th><th>No.</th><th>Alumno</th><th>Pres.</th><th>Aus.</th><th>Ret.</th><th>Just.</th><th>% pres.</th></tr>
    </thead>
    <tbody>
    @forelse ($r['alumnos'] as $a)
        <tr class="{{ $a['alerta_faltas'] ? 'alerta' : '' }}">
            <td>{{ $a['grupo'] }}</td><td>{{ $a['numero_lista'] }}</td><td>{{ $a['alumno'] }}</td>
            <td>{{ $a['presentes'] }}</td><td>{{ $a['ausentes'] }}</td><td>{{ $a['retardos'] }}</td><td>{{ $a['justificadas'] }}</td>
            <td>{{ $a['porcentaje_presentes'] === null ? 'Sin datos' : $a['porcentaje_presentes'].'%' }}</td>
        </tr>
    @empty
        <tr><td colspan="8">Sin datos en el periodo.</td></tr>
    @endforelse
    </tbody>
</table>
<p>Las filas sombreadas tienen {{ $r['umbral_faltas'] }} o más ausencias sin justificar en el periodo. Se excluyen fines de semana y días no laborables.</p>
</body>
</html>
