import { nombreCompleto } from '../core/api.service';

export interface Opcion { valor: any; texto: string }
export interface Campo {
  nombre: string; etiqueta: string;
  tipo: 'text' | 'number' | 'date' | 'time' | 'select' | 'checkbox' | 'password' | 'textarea';
  requerido?: boolean; max?: number; min?: number; ayuda?: string;
  opciones?: Opcion[];
  /** Opciones cargadas por AJAX desde un catálogo. */
  origen?: { url: string; valor: string; texto: (r: any) => string; params?: Record<string, any> };
  soloCrear?: boolean; soloEditar?: boolean;
}
export interface Columna { texto: string; valor: (r: any) => any; badge?: boolean }
export interface ConfigCrud {
  titulo: string; singular: string; url: string; id: string;
  columnas: Columna[]; campos: Campo[];
  /** 'activo' = baja lógica; 'eliminar' = DELETE (409 si hay referencias); null = sin baja. */
  baja: 'activo' | 'eliminar' | null;
  buscar?: boolean; soloLectura?: boolean;
  restablecer?: boolean;
  filtros?: Campo[];
}

const si = (v: any) => (v ? 'Sí' : 'No');
const ESTADO_ACTIVO: Columna = { texto: 'Estado', valor: r => (r.activo ? 'Activo' : 'Inactivo'), badge: true };

export const CONFIGS: Record<string, ConfigCrud> = {
  usuarios: {
    titulo: 'Cuentas de acceso', singular: 'cuenta', url: 'usuarios', id: 'idUsuarios', baja: 'activo', buscar: true, restablecer: true,
    filtros: [{ nombre: 'rol', etiqueta: 'Rol', tipo: 'select', opciones: [{ valor: 'administrador', texto: 'Administrador' }, { valor: 'maestro', texto: 'Maestro' }] }],
    columnas: [{ texto: 'Usuario', valor: r => r.Usuario }, { texto: 'Rol', valor: r => r.rol }, ESTADO_ACTIVO],
    campos: [
      { nombre: 'Usuario', etiqueta: 'Usuario', tipo: 'text', requerido: true, max: 50, ayuda: 'Letras, números, punto, guion y guion bajo.' },
      { nombre: 'password', etiqueta: 'Contraseña', tipo: 'password', requerido: true, min: 8, soloCrear: true, ayuda: 'Mínimo 8 caracteres.' },
      { nombre: 'rol', etiqueta: 'Rol', tipo: 'select', requerido: true, opciones: [{ valor: 'administrador', texto: 'Administrador' }, { valor: 'maestro', texto: 'Maestro' }] },
      { nombre: 'activo', etiqueta: 'Cuenta activa', tipo: 'checkbox' },
    ],
  },
  maestros: {
    titulo: 'Maestros', singular: 'maestro', url: 'maestros', id: 'idMaestros', baja: 'eliminar', buscar: true,
    columnas: [
      { texto: 'Nombre', valor: r => nombreCompleto(r) }, { texto: 'Cuenta', valor: r => r.usuario?.Usuario }, { texto: 'Teléfono', valor: r => r.telefono },
    ],
    campos: [
      { nombre: 'idUsuarios', etiqueta: 'Cuenta de acceso (rol maestro)', tipo: 'select', requerido: true, origen: { url: 'usuarios', params: { rol: 'maestro' }, valor: 'idUsuarios', texto: r => r.Usuario } },
      { nombre: 'Nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'ap_paterno', etiqueta: 'Apellido paterno', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'ap_materno', etiqueta: 'Apellido materno', tipo: 'text', max: 50 },
      { nombre: 'telefono', etiqueta: 'Teléfono', tipo: 'text', max: 15 },
    ],
  },
  ciclos: {
    titulo: 'Ciclos escolares', singular: 'ciclo', url: 'ciclos', id: 'idCiclos_escolares', baja: 'eliminar', buscar: true,
    columnas: [{ texto: 'Nombre', valor: r => r.Nombre }, { texto: 'Inicio', valor: r => r.fecha_inicio }, { texto: 'Fin', valor: r => r.fecha_fin }, ESTADO_ACTIVO],
    campos: [
      { nombre: 'Nombre', etiqueta: 'Nombre (ej. 2026-2027)', tipo: 'text', requerido: true, max: 45 },
      { nombre: 'fecha_inicio', etiqueta: 'Fecha de inicio', tipo: 'date', requerido: true },
      { nombre: 'fecha_fin', etiqueta: 'Fecha de fin', tipo: 'date', requerido: true },
      { nombre: 'activo', etiqueta: 'Ciclo activo (solo uno a la vez)', tipo: 'checkbox' },
    ],
  },
  grados: {
    titulo: 'Grados', singular: 'grado', url: 'grados', id: 'idGrados', baja: 'eliminar', buscar: true,
    columnas: [{ texto: 'Número', valor: r => r.Numero }, { texto: 'Descripción', valor: r => r.descripcion }],
    campos: [
      { nombre: 'Numero', etiqueta: 'Número (1 a 6)', tipo: 'number', requerido: true, min: 1, max: 6 },
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'text', max: 45 },
    ],
  },
  turnos: {
    titulo: 'Turnos', singular: 'turno', url: 'turnos', id: 'idTurnos', baja: 'eliminar', buscar: true,
    columnas: [{ texto: 'Nombre', valor: r => r.nombre }, { texto: 'Entrada', valor: r => String(r.hora_entrada).slice(0, 5) }, { texto: 'Salida', valor: r => String(r.hora_salida).slice(0, 5) }],
    campos: [
      { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 45 },
      { nombre: 'hora_entrada', etiqueta: 'Hora de entrada', tipo: 'time', requerido: true },
      { nombre: 'hora_salida', etiqueta: 'Hora de salida', tipo: 'time', requerido: true },
    ],
  },
  aulas: {
    titulo: 'Aulas', singular: 'aula', url: 'aulas', id: 'idAulas', baja: 'eliminar', buscar: true,
    columnas: [{ texto: 'Nombre', valor: r => r.nombre }, { texto: 'Capacidad', valor: r => r.capacidad }, { texto: 'Descripción', valor: r => r.descripcion }],
    campos: [
      { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 45 },
      { nombre: 'capacidad', etiqueta: 'Capacidad', tipo: 'number', requerido: true, min: 1 },
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'text', max: 150 },
    ],
  },
  grupos: {
    titulo: 'Grupos', singular: 'grupo', url: 'grupos', id: 'idGrupos', baja: 'eliminar', buscar: true,
    filtros: [
      { nombre: 'idCiclos_escolares', etiqueta: 'Ciclo', tipo: 'select', origen: { url: 'ciclos', valor: 'idCiclos_escolares', texto: r => r.Nombre } },
      { nombre: 'idGrados', etiqueta: 'Grado', tipo: 'select', origen: { url: 'grados', valor: 'idGrados', texto: r => r.Numero + '°' } },
    ],
    columnas: [
      { texto: 'Grupo', valor: r => `${r.grado?.Numero ?? ''}° ${r.nombre_Grupo}` }, { texto: 'Ciclo', valor: r => r.ciclo?.Nombre },
      { texto: 'Maestro', valor: r => nombreCompleto(r.maestro) }, { texto: 'Turno', valor: r => r.turno?.nombre }, { texto: 'Aula', valor: r => r.aula?.nombre },
    ],
    campos: [
      { nombre: 'idCiclos_escolares', etiqueta: 'Ciclo escolar', tipo: 'select', requerido: true, origen: { url: 'ciclos', valor: 'idCiclos_escolares', texto: r => r.Nombre } },
      { nombre: 'idGrados', etiqueta: 'Grado', tipo: 'select', requerido: true, origen: { url: 'grados', valor: 'idGrados', texto: r => r.Numero + '° ' + (r.descripcion ?? '') } },
      { nombre: 'nombre_Grupo', etiqueta: 'Nombre del grupo (ej. A)', tipo: 'text', requerido: true, max: 45 },
      { nombre: 'idMaestros', etiqueta: 'Maestro responsable', tipo: 'select', requerido: true, origen: { url: 'maestros', valor: 'idMaestros', texto: r => nombreCompleto(r) } },
      { nombre: 'idTurnos', etiqueta: 'Turno', tipo: 'select', requerido: true, origen: { url: 'turnos', valor: 'idTurnos', texto: r => r.nombre } },
      { nombre: 'idAulas', etiqueta: 'Aula', tipo: 'select', requerido: true, origen: { url: 'aulas', valor: 'idAulas', texto: r => `${r.nombre} (cap. ${r.capacidad})` } },
    ],
  },
  inscripciones: {
    titulo: 'Inscripciones', singular: 'inscripción', url: 'inscripciones', id: 'idInscripciones', baja: 'eliminar', buscar: true,
    filtros: [
      { nombre: 'idCiclos_escolares', etiqueta: 'Ciclo', tipo: 'select', origen: { url: 'ciclos', valor: 'idCiclos_escolares', texto: r => r.Nombre } },
      { nombre: 'idGrupos', etiqueta: 'Grupo', tipo: 'select', origen: { url: 'grupos', valor: 'idGrupos', texto: r => `${r.grado?.Numero ?? ''}° ${r.nombre_Grupo} · ${r.ciclo?.Nombre ?? ''}` } },
    ],
    columnas: [
      { texto: 'Lista', valor: r => r.numero_lista }, { texto: 'Alumno', valor: r => nombreCompleto(r.alumno) }, { texto: 'Grupo', valor: r => r.grupo?.nombre_Grupo },
      { texto: 'Ciclo', valor: r => r.ciclo?.Nombre }, { texto: 'Fecha', valor: r => r.fecha_inscripcion },
    ],
    campos: [
      { nombre: 'idAlumnos', etiqueta: 'Alumno (activo)', tipo: 'select', requerido: true, soloCrear: true, origen: { url: 'alumnos', params: { activo: 1 }, valor: 'idAlumnos', texto: r => `${nombreCompleto(r)} · ${r.CURP}` } },
      { nombre: 'idGrupos', etiqueta: 'Grupo (define el ciclo)', tipo: 'select', requerido: true, soloCrear: true, origen: { url: 'grupos', valor: 'idGrupos', texto: r => `${r.grado?.Numero ?? ''}° ${r.nombre_Grupo} · ${r.ciclo?.Nombre ?? ''}` } },
      { nombre: 'numero_lista', etiqueta: 'Número de lista', tipo: 'number', min: 1, max: 200, ayuda: 'Vacío = siguiente número disponible.' },
      { nombre: 'fecha_inscripcion', etiqueta: 'Fecha de inscripción', tipo: 'date', requerido: true },
    ],
  },
  tutores: {
    titulo: 'Tutores', singular: 'tutor', url: 'tutores', id: 'idTutores', baja: 'eliminar', buscar: true,
    columnas: [{ texto: 'Nombre', valor: r => nombreCompleto(r) }, { texto: 'Teléfono', valor: r => r.telefono }],
    campos: [
      { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'ap_paterno', etiqueta: 'Apellido paterno', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'ap_materno', etiqueta: 'Apellido materno', tipo: 'text', max: 50 },
      { nombre: 'telefono', etiqueta: 'Teléfono', tipo: 'text', requerido: true, max: 15 },
    ],
  },
  alumnos: {
    titulo: 'Alumnos', singular: 'alumno', url: 'alumnos', id: 'idAlumnos', baja: 'activo', buscar: true,
    filtros: [{ nombre: 'activo', etiqueta: 'Estado', tipo: 'select', opciones: [{ valor: 1, texto: 'Activos' }, { valor: 0, texto: 'Inactivos' }] }],
    columnas: [
      { texto: 'CURP', valor: r => r.CURP }, { texto: 'Nombre', valor: r => nombreCompleto(r) }, { texto: 'Nacimiento', valor: r => r.fecha_nacimiento },
      { texto: 'Tutor', valor: r => nombreCompleto(r.tutor) }, ESTADO_ACTIVO,
    ],
    campos: [
      { nombre: 'CURP', etiqueta: 'CURP', tipo: 'text', requerido: true, max: 18, ayuda: '18 caracteres; debe ser única.' },
      { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'ap_paterno', etiqueta: 'Apellido paterno', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'ap_materno', etiqueta: 'Apellido materno', tipo: 'text', max: 50 },
      { nombre: 'fecha_nacimiento', etiqueta: 'Fecha de nacimiento', tipo: 'date', requerido: true },
      { nombre: 'idTutores', etiqueta: 'Tutor', tipo: 'select', requerido: true, origen: { url: 'tutores', valor: 'idTutores', texto: r => `${nombreCompleto(r)} · ${r.telefono}` } },
      { nombre: 'activo', etiqueta: 'Alumno activo', tipo: 'checkbox' },
    ],
  },
  'dias-no-laborables': {
    titulo: 'Calendario: días no laborables', singular: 'día no laborable', url: 'dias-no-laborables', id: 'idDias_no_laborables', baja: 'eliminar', buscar: true,
    filtros: [{ nombre: 'idCiclos_escolares', etiqueta: 'Ciclo', tipo: 'select', origen: { url: 'ciclos', valor: 'idCiclos_escolares', texto: r => r.Nombre } }],
    columnas: [{ texto: 'Fecha', valor: r => r.fecha }, { texto: 'Motivo', valor: r => r.motivo }, { texto: 'Ciclo', valor: r => r.ciclo?.Nombre }],
    campos: [
      { nombre: 'idCiclos_escolares', etiqueta: 'Ciclo escolar', tipo: 'select', requerido: true, origen: { url: 'ciclos', valor: 'idCiclos_escolares', texto: r => r.Nombre } },
      { nombre: 'fecha', etiqueta: 'Fecha', tipo: 'date', requerido: true },
      { nombre: 'motivo', etiqueta: 'Motivo', tipo: 'text', requerido: true, max: 100 },
    ],
  },
  'motivos-justificacion': {
    titulo: 'Motivos de justificación', singular: 'motivo', url: 'motivos-justificacion', id: 'idMotivos_justificacion', baja: 'eliminar', buscar: true,
    columnas: [{ texto: 'Nombre', valor: r => r.nombre }, { texto: 'Descripción', valor: r => r.descripcion }],
    campos: [
      { nombre: 'nombre', etiqueta: 'Nombre', tipo: 'text', requerido: true, max: 50 },
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'text', max: 150 },
    ],
  },
};

export { si };
