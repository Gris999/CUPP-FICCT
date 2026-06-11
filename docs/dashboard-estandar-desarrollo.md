# Estandar de Desarrollo del Dashboard CUP FICCT

## Estado del documento

- Tipo: documento vivo
- Objetivo: definir la base tecnica, visual y organizativa del dashboard interno del sistema
- Alcance: aplica a lo ya implementado y a todos los modulos futuros
- Regla de mantenimiento: este archivo debe revisarse y actualizarse conforme avancemos en nuevos casos de uso

## Proposito

Este documento estandariza como debe construirse el dashboard autenticado del sistema CUP FICCT para evitar duplicacion, mantener consistencia visual y permitir que los casos de uso actuales y futuros se implementen sobre una misma base.

La idea central no es optimizar solo las vistas existentes, sino dejar una estructura comun que sirva para:

- `CU2` Iniciar sesion
- `CU3` Cerrar sesion
- `CU4` Recuperar contrasena
- `CU5` Gestionar perfil
- `CU6` Gestionar usuarios y roles
- `CU1` Registrar cuenta de postulante
- `CU8` Gestionar inscripcion
- `CU9` Verificar requisitos
- `CU10` Gestionar pago
- `CU11` Finalizar inscripcion
- Paquete academico
- Paquete evaluacion y admision
- Paquete reportes y auditoria

## Principios base

1. Mantener la logica funcional existente.  
   No se deben romper las rutas, controladores, validaciones y flujos ya implementados salvo que el cambio sea necesario y aprobado.

2. Mantener la estructura por paquetes.  
   Toda pantalla interna debe responder a la organizacion del sistema por paquetes funcionales.

3. Mantener consistencia visual.  
   Todas las vistas autenticadas deben compartir la misma identidad visual CUP FICCT.

4. Evitar duplicacion.  
   Sidebar, branding, scripts comunes, contenedores base, mensajes y componentes visuales no deben volver a copiarse vista por vista.

5. Pensar en crecimiento.  
   Cada nuevo CU debe integrarse a una base ya preparada, no crear otra pantalla aislada.

6. Separar estructura comun de contenido especifico.  
   El layout, el menu, los scripts del dashboard y los estilos compartidos deben vivir fuera de las vistas especificas de cada modulo.

## Objetivos tecnicos

- Reducir el peso y la duplicacion entre vistas como `perfil` y `usuarios`
- Mejorar rendimiento percibido sin perder el estilo visual del sistema
- Facilitar mantenimiento y ampliacion de modulos futuros
- Estandarizar la navegacion por rol
- Tener una base lista para todos los paquetes del sistema

## Estructura objetivo

### 1. Layout maestro del dashboard

Se debe crear un layout base para todas las pantallas autenticadas, por ejemplo:

- `resources/views/layouts/dashboard.blade.php`

Este layout debe contener:

- estructura general de pagina
- sidebar lateral
- branding CUP FICCT
- boton hamburguesa
- overlay responsive
- contenedor principal del contenido
- espacio para breadcrumb
- espacio para titulo del modulo
- area para mensajes flash
- scripts compartidos del dashboard

### 2. Partials reutilizables

Se deben separar piezas repetidas en partials reutilizables. Ejemplos sugeridos:

- `resources/views/partials/dashboard/sidebar.blade.php`
- `resources/views/partials/dashboard/sidebar-brand.blade.php`
- `resources/views/partials/dashboard/sidebar-user.blade.php`
- `resources/views/partials/dashboard/breadcrumb.blade.php`
- `resources/views/partials/dashboard/flash-messages.blade.php`
- `resources/views/partials/dashboard/metrics.blade.php`
- `resources/views/partials/dashboard/table-actions.blade.php`
- `resources/views/partials/dashboard/empty-state.blade.php`
- `resources/views/partials/dashboard/form-actions.blade.php`

### 3. Configuracion comun del menu lateral

La definicion del dashboard por rol no debe vivir dentro de cada vista Blade grande.

Debe centralizarse en una sola fuente, por ejemplo:

- helper dedicado
- clase de soporte
- archivo de configuracion

Esa fuente comun debe definir:

- paquetes del sistema
- iconos por paquete
- items por paquete
- items visibles por rol
- items activos por ruta
- items pendientes o `Proximo`
- orden del menu

## Estructura funcional del sidebar

El sidebar debe seguir estas reglas:

1. Mostrar paquetes funcionales, no listas sueltas de enlaces.
2. Mostrar solo opciones permitidas por el rol autenticado.
3. Funcionar como acordeon.
4. Solo un paquete puede estar abierto a la vez.
5. Debe soportar colapsado en escritorio.
6. Debe soportar modo overlay en pantallas medianas y pequenas.
7. El scroll del menu debe ocurrir dentro del sidebar, no en el fondo.
8. El overlay no debe bloquear la interaccion del propio sidebar.

## Paquetes funcionales oficiales

1. Autenticacion y Administracion de Usuarios
2. Inscripcion y Pagos de Postulantes
3. Gestion Academica, Docentes y Grupos
4. Evaluacion y Admision por Cupos
5. Resultados, Reportes y Auditoria

## Roles base a contemplar

El dashboard y sus modulos deben estar preparados para al menos estos roles:

- Administrador
- Coordinador Academico
- Docente
- Postulante
- Autoridad Academica

## Estandar visual del dashboard

### Identidad visual

- fondo oscuro
- acentos naranjas
- tipografia clara de alta legibilidad
- contenedores con borde naranja tenue
- estados activos e inactivos visibles
- paneles con jerarquia clara

### Comportamiento visual

- mismo sidebar en todos los modulos internos
- mismo contenedor principal
- mismo sistema de breadcrumb
- mismas tarjetas de metricas
- mismos badges de rol
- mismos badges de estado
- mismas acciones de tabla
- mismo estilo de panel lateral de alta y edicion

### Restricciones visuales

- no crear vistas aisladas con otro lenguaje visual
- no duplicar un dashboard completo dentro de cada modulo
- no dejar botones ambiguos sin funcion real
- no mostrar acciones que aparenten funcionar si aun no tienen backend

## Estandar de implementacion por modulo

Cada nuevo caso de uso autenticado debe seguir este patron:

1. Definir ruta
2. Definir controlador
3. Extender layout maestro del dashboard
4. Declarar breadcrumb
5. Activar item del sidebar correspondiente
6. Reutilizar componentes visuales comunes
7. Mantener estilos locales minimos
8. Colocar la logica en controlador o servicio, no en Blade
9. Marcar claramente lo pendiente como `Proximo` si aun no existe backend

## Estandar del modulo de gestion

Aplica especialmente a modulos administrativos como `CU6`:

- tabla principal a la izquierda o en area principal
- panel lateral de alta y edicion a la derecha o como overlay contextual
- boton explicito para abrir formulario de alta
- edicion abierta solo cuando el usuario la solicite
- acciones claras y con una sola responsabilidad
- eliminar botones ambiguos o sin funcion

## Estandar del panel lateral de alta y edicion

El panel lateral debe seguir estas reglas:

1. No mostrarse siempre.  
   Debe abrirse por accion explicita como `Nuevo usuario` o `Editar`.

2. Tener contexto claro.  
   Debe indicar si el usuario esta creando o editando.

3. Mostrar acciones reales.  
   Solo botones que ejecuten flujos existentes.

4. Permitir cancelar y volver al estado base del modulo.

5. Si muestra informacion contextual de roles o estados, esta debe ser dinamica y salir de base de datos o configuracion comun, no hardcodeada sin relacion con el sistema real.

## Estandar de rendimiento

La optimizacion debe hacerse sin romper la estructura ni la logica del sistema.

### Reglas

1. Mantener el mismo look general.
2. Reducir duplicacion de HTML, CSS y JS.
3. Sacar estilos comunes del inline repetido.
4. Reducir efectos visuales costosos donde no aporten valor real.
5. Mantener un solo script comun para sidebar, overlay, bloqueo de scroll y acordeon.

### Causas actuales detectadas

- vistas Blade muy grandes
- CSS inline duplicado
- scripts repetidos por vista
- muchos efectos visuales pesados
- modo `APP_DEBUG=true`
- falta de caches de config, rutas y eventos

## Orden estandar de refactor

### Fase 1. Base comun

1. Crear layout maestro del dashboard
2. Crear partials reutilizables
3. Centralizar menu lateral por rol
4. Centralizar scripts del dashboard
5. Centralizar estilos base compartidos

### Fase 2. Migracion de modulos existentes

1. Migrar `perfil`
2. Migrar `usuarios y roles`
3. Ajustar responsive y scroll del sidebar
4. Eliminar duplicacion residual

### Fase 3. Preparacion para modulos futuros

1. Definir plantilla estandar de modulo
2. Definir plantilla estandar de tabla administrativa
3. Definir plantilla estandar de formulario lateral
4. Definir plantilla estandar de metricas
5. Dejar documentado como conectar cada nuevo CU al dashboard

### Fase 4. Expansion funcional

Implementar los siguientes CUs usando esta misma base:

- `CU1` Registrar cuenta de postulante
- `CU8` Gestionar inscripcion
- `CU9` Verificar requisitos
- `CU10` Gestionar pago
- `CU11` Finalizar inscripcion
- luego paquete academico
- luego paquete evaluacion
- luego paquete reportes y auditoria

## Estandar de carpetas sugerido

La estructura sugerida para vistas autenticadas es:

- `resources/views/layouts/dashboard.blade.php`
- `resources/views/partials/dashboard/...`
- `resources/views/auth/...`
- `resources/views/inscripcion-pagos/...`
- `resources/views/academico-docente-grupos/...`
- `resources/views/evaluacion-admision/...`
- `resources/views/reportes-auditoria/...`

Si luego conviene, tambien se puede crear una capa de componentes Blade reutilizables.

## Regla de mantenimiento de este archivo

Este documento debe actualizarse cuando ocurra alguna de estas situaciones:

- se cree un nuevo layout base
- se cambie la estructura del sidebar
- se agreguen nuevos roles visibles en el dashboard
- se definan nuevos componentes base reutilizables
- se establezcan nuevas convenciones para modulos futuros
- se detecten restricciones tecnicas o visuales importantes

## Regla de trabajo para Codex en este proyecto

Cada vez que se implemente un nuevo caso de uso del dashboard, se debe:

1. leer este documento
2. respetar la estructura comun
3. no crear una pantalla aislada fuera del dashboard comun
4. no duplicar sidebar, branding y scripts si ya existen en base comun
5. actualizar este archivo si aparece una nueva convencion o mejora estructural

## Regla maestra de navegacion

La navegacion del dashboard no debe definirse vista por vista.

Debe resolverse con esta formula:

`visibilidad final = paquete + item + rol + fase del proceso + backend disponible`

Eso significa:

- si un rol no tiene acceso a un paquete, ese paquete no se muestra
- si un rol tiene acceso parcial, se muestran solo algunos items del paquete
- si el item todavia no corresponde por fase, se bloquea o se oculta
- si el backend aun no existe, se marca como `Proximo`
- si el rol, la fase y el backend lo permiten, el item se habilita

## Regla del sidebar por paquetes

El sidebar debe seguir siempre estas reglas:

1. organizarse unicamente por paquetes oficiales
2. cada paquete debe ser desplegable
3. cada paquete contiene sus casos de uso o vistas equivalentes
4. solo se muestran paquetes que tengan al menos un item visible para el usuario
5. si un paquete no corresponde al rol o fase, no se muestra
6. si un item corresponde al usuario pero aun no esta disponible, puede verse bloqueado o como `Proximo`

## Estados posibles de un item del menu

Cada item del sidebar debe soportar estos estados:

- `habilitado`
- `bloqueado`
- `oculto`
- `proximo`

### Habilitado

- tiene ruta real
- tiene backend funcional
- el usuario puede entrar

### Bloqueado

- el usuario ve la opcion
- aun no puede usarla por fase o condicion del proceso
- no debe aparentar estar operativa si todavia no corresponde

### Oculto

- no se muestra
- aplica cuando no corresponde al rol o aun no tiene sentido mostrarlo

### Proximo

- el item puede verse como referencia del modulo futuro
- no tiene backend habilitado
- debe indicarse visualmente que aun no esta implementado

## Regla especial para Postulante

El postulante usa la misma base de dashboard que los otros roles, pero su menu no debe ser fijo.

Debe funcionar como un dashboard por fases del proceso, sin romper la arquitectura por paquetes.

Eso significa:

- el postulante sigue viendo paquetes oficiales
- dentro de cada paquete, los items cambian de estado segun el avance del proceso
- no se le deben mostrar opciones administrativas
- no se le deben mostrar funciones de evaluacion o resultados antes de tiempo

## Paquetes visibles potenciales para Postulante

El postulante puede llegar a ver, segun fase, estos paquetes:

### Autenticacion y Administracion de Usuarios

- Gestionar perfil
- Cerrar sesion

### Inscripcion y Pagos de Postulantes

- Mi inscripcion
- Mis documentos
- Pago de inscripcion
- Estado de inscripcion

### Gestion Academica, Docentes y Grupos

- Mi grupo
- Mi horario
- Mis materias

### Evaluacion y Admision por Cupos

- Mis notas
- Estado academico

### Resultados, Reportes y Auditoria

- Consultar resultado final
- Descargar constancia

## Fases recomendadas del proceso del Postulante

Se recomienda manejar un estado principal:

- `estado_postulacion`

Valores sugeridos:

- `CUENTA_CREADA`
- `PERFIL_COMPLETO`
- `INSCRIPCION_BORRADOR`
- `INSCRIPCION_ENVIADA`
- `DOCUMENTOS_PENDIENTES`
- `DOCUMENTOS_EN_REVISION`
- `DOCUMENTOS_OBSERVADOS`
- `DOCUMENTOS_APROBADOS`
- `PAGO_PENDIENTE`
- `PAGO_EN_REVISION`
- `PAGO_CONFIRMADO`
- `INSCRIPCION_FINALIZADA`
- `GRUPO_ASIGNADO`
- `EVALUACION_EN_CURSO`
- `RESULTADO_CALCULADO`
- `RESULTADO_PUBLICADO`

Adicionalmente, se recomienda manejar estados complementarios:

- `estado_inscripcion`
- `estado_documentos`
- `estado_pago`
- `estado_resultado`
- `estado_grupo`
- opcionalmente `estado_evaluacion`

## Visibilidad por paquetes para Postulante segun fase

### Fase `CUENTA_CREADA`

Visible:

- `Autenticacion y Administracion de Usuarios`
  - Gestionar perfil
- `Inscripcion y Pagos de Postulantes`
  - Mi inscripcion
  - Estado de inscripcion

Bloqueado u oculto:

- Mis documentos
- Pago de inscripcion
- Gestion Academica, Docentes y Grupos
- Evaluacion y Admision por Cupos
- Resultados, Reportes y Auditoria

### Fase `INSCRIPCION_ENVIADA`

Visible:

- `Autenticacion y Administracion de Usuarios`
  - Gestionar perfil
- `Inscripcion y Pagos de Postulantes`
  - Mi inscripcion
  - Mis documentos
  - Estado de inscripcion

Bloqueado:

- Pago de inscripcion

Oculto:

- Gestion Academica, Docentes y Grupos
- Evaluacion y Admision por Cupos
- Resultados, Reportes y Auditoria

### Fase `DOCUMENTOS_APROBADOS`

Visible:

- `Autenticacion y Administracion de Usuarios`
  - Gestionar perfil
- `Inscripcion y Pagos de Postulantes`
  - Mi inscripcion
  - Mis documentos
  - Pago de inscripcion
  - Estado de inscripcion

Oculto:

- Gestion Academica, Docentes y Grupos
- Evaluacion y Admision por Cupos
- Resultados, Reportes y Auditoria

### Fase `INSCRIPCION_FINALIZADA`

Visible:

- `Autenticacion y Administracion de Usuarios`
  - Gestionar perfil
- `Inscripcion y Pagos de Postulantes`
  - Mi inscripcion
  - Mis documentos
  - Pago de inscripcion
  - Estado de inscripcion
- `Gestion Academica, Docentes y Grupos`
  - Mi grupo
  - Mi horario
  - Mis materias

Oculto:

- Evaluacion y Admision por Cupos
- Resultados, Reportes y Auditoria

### Fase `EVALUACION_EN_CURSO`

Visible:

- `Autenticacion y Administracion de Usuarios`
  - Gestionar perfil
- `Inscripcion y Pagos de Postulantes`
  - Mi inscripcion
  - Mis documentos
  - Pago de inscripcion
  - Estado de inscripcion
- `Gestion Academica, Docentes y Grupos`
  - Mi grupo
  - Mi horario
  - Mis materias
- `Evaluacion y Admision por Cupos`
  - Mis notas
  - Estado academico

Oculto:

- Resultados, Reportes y Auditoria

### Fase `RESULTADO_PUBLICADO`

Visible:

- `Autenticacion y Administracion de Usuarios`
  - Gestionar perfil
- `Inscripcion y Pagos de Postulantes`
  - Mi inscripcion
  - Mis documentos
  - Pago de inscripcion
  - Estado de inscripcion
- `Gestion Academica, Docentes y Grupos`
  - Mi grupo
  - Mi horario
  - Mis materias
- `Evaluacion y Admision por Cupos`
  - Mis notas
  - Estado academico
- `Resultados, Reportes y Auditoria`
  - Consultar resultado final
  - Descargar constancia

## Aclaracion importante sobre Evaluacion

Las opciones de evaluacion del postulante deben respetar el paquete oficial.

Por lo tanto:

- `Mis notas` no pertenece a `Gestion Academica, Docentes y Grupos`
- `Mis notas` pertenece a `Evaluacion y Admision por Cupos`

La separacion recomendada es esta:

- `Gestion Academica, Docentes y Grupos`
  - Mi grupo
  - Mi horario
  - Mis materias
- `Evaluacion y Admision por Cupos`
  - Mis notas
  - Estado academico
- `Resultados, Reportes y Auditoria`
  - Consultar resultado final
  - Descargar constancia

## Regla tecnica de implementacion

La implementacion debe resolverse en tres capas:

### Capa 1. Configuracion base

El archivo `config/dashboard.php` debe definir:

- paquetes
- items por paquete
- iconos
- rutas
- roles permitidos
- si el item esta implementado o es `proximo`
- si el item soporta bloqueo por fase

### Capa 2. Resolucion de navegacion

Se debe usar una capa intermedia como helper, clase de soporte o servicio simple para resolver el menu final segun:

- usuario autenticado
- rol
- fase
- estados secundarios
- backend disponible

Esa capa debe devolver:

- paquetes visibles
- items visibles
- items bloqueados
- item activo
- estado visual del item

### Capa 3. Layout maestro

El layout maestro del dashboard solo debe renderizar la estructura comun y la navegacion ya resuelta.

No debe acumular logica de negocio grande dentro del Blade.

## Regla para modulos no implementados

Lo pendiente tambien debe seguir esta misma idea.

No solo lo ya construido.

Por lo tanto:

- si el paquete existe pero el CU aun no se desarrollo, se muestra como `Proximo`
- si el CU existe pero depende de una fase aun no alcanzada, se muestra `Bloqueado`
- si no corresponde al rol, se `Oculta`
- si ya corresponde y tiene backend real, se `Habilita`

## Orden funcional recomendado desde esta base

Una vez fijado este estandar, el orden recomendado es:

1. implementar `CU1` Registrar cuenta de postulante
2. crear el estado inicial del postulante
3. crear el dashboard inicial del postulante bajo esta regla por paquetes
4. implementar `CU8` Gestionar inscripcion de postulantes
5. implementar `CU9` Verificar requisitos del postulante
6. implementar `CU10` Gestionar pago de inscripcion
7. implementar `CU11` Finalizar inscripcion del postulante
8. habilitar progresivamente los paquetes academico, evaluacion y resultados segun fase

## Estado actual respecto al estandar

### Ya implementado

- `CU1` Registrar cuenta de postulante
- `CU2` Iniciar sesion
- `CU3` Cerrar sesion
- `CU4` Recuperar contrasena
- `CU5` Gestionar perfil
- `CU6` Gestionar usuarios y roles
- layout maestro comun en `resources/views/layouts/dashboard.blade.php`
- partials base del dashboard en `resources/views/partials/dashboard/`
- configuracion central del sidebar por rol en `config/dashboard.php`
- sidebar por rol con paquetes funcionales
- dashboard inicial del postulante por fase `CUENTA_CREADA`
- responsive con overlay
- scroll interno del sidebar
- acordeon por paquetes
- migracion de `perfil` y `usuarios y roles` a la base compartida
- registro publico de postulante enlazado con `users` y `postulantes`
- base academica inicial con gestiones, materias, aulas, turnos y plantillas horarias
- `CU7` configuracion academica con vista real y edicion de gestion activa, materias, aulas, turnos y plantillas
- `CU12` gestion de docentes con creacion de cuenta real, ficha academica, entrega de credenciales iniciales y reset de contrasena
- `CU13` generacion automatica inicial de grupos academicos segun capacidad maxima y postulantes finalizados
- asignacion inicial de postulantes a grupos respetando turno preferido cuando hay cupo
- `CU14` modulo dedicado de asignacion manual y programacion automatica asistida de docentes/aulas por grupo con validacion de choques
- `CU15` consulta del postulante para grupo, horario y materias desde la asignacion real
- `CU16` consulta inicial de carga academica para docente con grupos, materias, aulas, horarios y estudiantes asignados

### Componentes base ya definidos

- `resources/views/layouts/dashboard.blade.php`
- `resources/views/partials/dashboard/sidebar.blade.php`
- `resources/views/partials/dashboard/sidebar-brand.blade.php`
- `resources/views/partials/dashboard/sidebar-user.blade.php`
- `resources/views/partials/dashboard/breadcrumb.blade.php`
- `resources/views/partials/dashboard/flash-messages.blade.php`
- `resources/views/partials/dashboard/icon.blade.php`
- `config/dashboard.php`

### Pendiente de construir sobre esta base

- metricas reutilizables como partial o componente
- acciones de tabla reutilizables como partial o componente
- estados vacios reutilizables
- formularios laterales reutilizables
- integracion de los modulos futuros sobre este mismo dashboard

## Proxima accion recomendada

La siguiente tarea funcional recomendada es:

`Seguir implementando los siguientes casos de uso autenticados usando esta base compartida, sin crear nuevas vistas aisladas fuera del dashboard comun.`

## Plan completo para paquete academico posterior a inscripcion

Esta seccion fija el plan de trabajo posterior a `CU11` para no mezclar responsabilidades entre casos de uso.

La regla general se mantiene:

`visibilidad final = paquete + item + rol + fase del proceso + backend disponible`

Por lo tanto, cada pantalla nueva debe entrar al paquete que le corresponde, respetando rol y fase. En el caso del postulante, ademas del rol `Postulante`, se debe considerar `estado_postulacion`.

### Punto de partida funcional

El flujo de inscripcion termina cuando se cumple:

- documentos aprobados
- pago confirmado
- `estado_pago = APROBADO`
- `estado_postulacion = INSCRIPCION_FINALIZADA`

Desde ese punto comienza el paquete:

- `Gestion Academica, Docentes y Grupos`

No se debe abrir evaluacion, notas, resultados o admision por cupos antes de que exista grupo y programacion academica.

### Decision funcional sobre grupos CUP

Un grupo CUP representa una seccion completa, no una materia individual.

Ejemplo:

- Grupo `A`
- Turno `MANANA`
- Capacidad maxima `70`
- Postulantes asignados
- Materias del CUP dentro del grupo:
  - Matematica
  - Fisica
  - Ingles
  - Computacion

Cada materia dentro del grupo debe tener:

- docente
- aula
- dia
- hora de inicio
- hora de fin

El postulante pertenece a un solo grupo CUP. Al pertenecer a un solo grupo, su horario se deriva de la programacion del grupo.

### Decision funcional sobre preferencia de turno

La preferencia de turno se pedira en la inscripcion inicial (`CU8`).

Motivo:

- forma parte de la solicitud del postulante
- queda registrada antes del pago
- el sistema la usa cuando el postulante llega a `INSCRIPCION_FINALIZADA`
- evita pedir datos adicionales despues de confirmar el pago

La preferencia no garantiza asignacion.

Regla:

- si hay cupo en el turno preferido, se asigna ahi
- si no hay cupo en el turno preferido, se asigna a otro turno disponible
- si no hay grupos con cupo, queda pendiente de asignacion

El dato debe guardarse en `inscripciones`, no en `postulantes`, porque corresponde a ese proceso de inscripcion.

Campo recomendado:

- `turno_preferido`

Valores sugeridos:

- `MANANA`
- `TARDE`
- `NOCHE`

### Reglas de horarios de la facultad

La facultad trabaja con bloques horarios institucionales.

Lunes, miercoles y viernes:

- inicio general: `07:00`
- duracion por clase: `1h30`
- ultima clase termina: `21:15`

Martes y jueves:

- inicio general: `07:00`
- duracion por clase: `2h15`
- ultima clase termina: `22:45`

Esto no significa que todos los grupos deban empezar a las `07:00` ni terminar en el ultimo bloque. Significa que las plantillas y horarios deben respetar esos rangos y duraciones.

### Reglas de aulas

Las aulas base de la facultad son:

- primer piso: aulas `11` a `17`
- segundo piso: aulas `21` a `27`
- tercer piso: aulas `31` a `37`
- cuarto piso: aulas `41` a `47`

Cada aula debe manejar:

- codigo
- piso
- capacidad
- estado activo/inactivo

### Casos de uso involucrados

#### `CU7` Gestionar configuracion academica

Este CU debe preparar la base academica:

- gestion academica activa
- capacidad maxima por grupo
- materias CUP
- aulas
- turnos
- plantillas horarias por turno
- parametros generales del curso preuniversitario

Materias base:

- Matematica
- Fisica
- Ingles
- Computacion

Turnos base:

- `MANANA`
- `TARDE`
- `NOCHE`

#### `CU12` Gestionar docentes

Este CU debe permitir:

- registrar docentes creando tambien su cuenta de acceso con rol `Docente`
- actualizar datos personales de acceso y ficha academica del docente
- activar o inactivar docentes
- entregar credenciales iniciales al administrador/coordinador despues de crear la cuenta
- resetear la contrasena de un docente y mostrar la nueva credencial temporal
- registrar especialidad u observaciones academicas

Regla de diseno:

- este debe ser el unico modulo donde se crean cuentas docentes manualmente
- la tabla debe mostrar datos de acceso, ficha academica, estado y acciones operativas
- las credenciales solo se muestran inmediatamente despues de crear o resetear, no se almacenan en texto plano

Opcional posterior:

- asociar docentes con materias que pueden dictar

#### `CU13` Gestionar grupos academicos

Este CU debe permitir generar y administrar grupos del CUP.

Regla de calculo:

`grupos_necesarios = ceil(postulantes_inscripcion_finalizada_sin_grupo / capacidad_maxima_grupo)`

Ejemplos:

- `70` postulantes con capacidad `70` generan `1` grupo
- `71` postulantes con capacidad `70` generan `2` grupos
- `700` postulantes con capacidad `70` generan `10` grupos
- `701` postulantes con capacidad `70` generan `11` grupos

La generacion debe considerar:

- gestion academica activa
- capacidad maxima configurada
- postulantes con `estado_postulacion = INSCRIPCION_FINALIZADA`
- postulantes que aun no tienen grupo
- preferencia de turno registrada en la inscripcion

Regla de prioridad:

- primera regla: calcular la cantidad de grupos solo con `ceil(total_postulantes_inscripcion_finalizada_sin_grupo / capacidad_maxima_grupo)`
- segunda regla: definir el turno de cada grupo segun la mayoria de preferencias de los postulantes que deben ser asignados
- la preferencia de turno no debe crear grupos adicionales por si sola

Ejemplo:

- si existen `13` postulantes y la capacidad es `70`, se crea `1` grupo aunque haya postulantes que prefieran manana, tarde y noche
- ese unico grupo toma el turno con mayor porcentaje de preferencia
- si hay empate, se usa el orden configurado de turnos como desempate

#### `CU14` Asignar docentes a materias y grupos

Este CU debe completar la programacion academica del grupo.

Cada programacion debe vincular:

- grupo
- materia
- docente
- aula
- dia
- hora inicio
- hora fin

Validaciones obligatorias:

- un aula no puede estar asignada a dos grupos en el mismo dia y bloque horario
- un docente no puede estar asignado a dos clases en el mismo dia y bloque horario
- un grupo no puede tener dos materias en el mismo dia y bloque horario
- el postulante no debe tener choque de materias, lo cual se evita si pertenece a un solo grupo con programacion valida

Diseno de pantalla:

- `Gestionar grupos` solo debe listar grupos, generar grupos y dar acceso a acciones generales
- la edicion detallada de docentes/aulas debe vivir en `Asignar docentes`
- `Asignar docentes` debe permitir seleccionar grupo, filtrar materias pendientes/completas, asignar docente y aula por materia del grupo, y ejecutar programacion automatica
- cuando una materia tiene varios bloques en la semana dentro del mismo grupo, una sola asignacion de docente/aula debe aplicarse a todos esos bloques
- al guardar desde `Asignar docentes`, el sistema debe volver a la misma pantalla y conservar el grupo seleccionado
- `Gestionar horarios` no es un CU nuevo; funciona como pantalla administrativa de apoyo para `CU13-CU14`
- `Gestionar horarios` debe permitir consultar la programacion por grupo, docente, aula o estado y realizar ajustes puntuales por bloque manteniendo las mismas validaciones de choque

#### `CU15` Consultar grupo y horario asignado

Este CU corresponde al postulante.

Disponible desde:

- `INSCRIPCION_FINALIZADA`

Comportamiento:

- si el postulante ya tiene grupo, muestra grupo, turno, materias, docentes, aulas y horario semanal
- si el postulante no tiene grupo, muestra estado pendiente de asignacion

#### `CU16` Consultar carga academica

Este CU corresponde al docente.

Debe permitir al docente visualizar:

- materias asignadas
- grupos asignados
- aulas
- horarios
- estudiantes de sus grupos

Depende de que `CU14` tenga programacion real.

### Plan de base de datos

La base ya tiene tablas academicas creadas, pero varias estan como esqueleto con `id` y timestamps. La implementacion debe ampliarlas con migrations nuevas, no crear tablas paralelas con otros nombres para el mismo concepto.

#### Tablas existentes a ampliar

`gestiones_academicas`

- `nombre`
- `codigo`
- `fecha_inicio`
- `fecha_fin`
- `capacidad_maxima_grupo`
- `estado`
- `activa`

`materias`

- `codigo`
- `nombre`
- `descripcion`
- `orden`
- `activa`

`aulas`

- `codigo`
- `piso`
- `capacidad`
- `activa`

`docentes`

- `user_id`
- `codigo_docente`
- `especialidad`
- `estado`
- `observaciones`

`grupos`

- `gestion_academica_id`
- `turno_id`
- `codigo`
- `nombre`
- `capacidad_maxima`
- `cantidad_postulantes`
- `estado`

`grupo_postulantes`

- `grupo_id`
- `postulante_id`
- `fecha_asignacion`
- `estado`

`horarios`

- `grupo_id`
- `materia_id`
- `docente_id`
- `aula_id`
- `dia`
- `hora_inicio`
- `hora_fin`
- `estado`

`inscripciones`

- `turno_preferido`

#### Tablas nuevas recomendadas

`turnos`

- `codigo`
- `nombre`
- `hora_inicio`
- `hora_fin`
- `activo`
- `orden`

`plantilla_horarios`

- `turno_id`
- `materia_id`
- `dia`
- `hora_inicio`
- `hora_fin`
- `orden`

#### Tabla opcional posterior

`docente_materias`

- `docente_id`
- `materia_id`

Esta tabla servira si se quiere validar que un docente solo pueda ser asignado a materias que esta habilitado para dictar.

### Plan de poblado inicial de base de datos

Se deben crear seeders para dejar la base academica utilizable.

`GestionAcademicaSeeder`

- gestion `CUP I-2026`
- capacidad maxima por grupo `70`
- activa `true`

`MateriasSeeder`

- `MAT` Matematica
- `FIS` Fisica
- `ING` Ingles
- `COM` Computacion

`AulasSeeder`

- aulas `11` a `17`, piso `1`
- aulas `21` a `27`, piso `2`
- aulas `31` a `37`, piso `3`
- aulas `41` a `47`, piso `4`

`TurnosSeeder`

- `MANANA`
- `TARDE`
- `NOCHE`

`PlantillaHorariosSeeder`

Plantilla inicial para `MANANA`:

- lunes, miercoles y viernes:
  - Matematica `07:00-08:30`
  - Fisica `08:30-10:00`
- martes y jueves:
  - Ingles `07:00-09:15`
  - Computacion `09:15-11:30`

Las plantillas de `TARDE` y `NOCHE` deben respetar las mismas reglas de duracion por dia, pero con bloques ubicados dentro de sus rangos correspondientes.

`DocentesSeeder`

Opcional para pruebas:

- crear docentes de prueba asociados a usuarios con rol `Docente`

### Plan de implementacion por entregas

#### Entrega 1. Base academica y seeders

Objetivo:

- dejar lista la base minima para `CU7`, `CU12`, `CU13`, `CU14`, `CU15` y `CU16`

Tareas:

1. crear migrations de ampliacion academica
2. crear `turnos`
3. crear `plantilla_horarios`
4. agregar `turno_preferido` a `inscripciones`
5. actualizar modelos y relaciones
6. crear seeders de gestion, materias, aulas, turnos y plantillas
7. validar migracion y poblado inicial con pruebas

#### Entrega 2. Preferencia de turno en `CU8`

Objetivo:

- pedir turno preferido en la inscripcion inicial

Tareas:

1. agregar campo en formulario de inscripcion
2. validar contra turnos activos
3. guardar en `inscripciones.turno_preferido`
4. mostrar la preferencia en estado de inscripcion
5. mantener compatibilidad con registros existentes dejando el campo nullable

#### Entrega 3. Generacion automatica de grupos en `CU13`

Objetivo:

- generar grupos segun postulantes inscritos y capacidad maxima

Tareas:

1. crear servicio de generacion de grupos
2. contar postulantes `INSCRIPCION_FINALIZADA` sin grupo
3. calcular grupos con `ceil(total / capacidad)`
4. crear grupos por gestion y turno
5. asignar postulantes intentando respetar `turno_preferido`
6. si no hay cupo en el turno preferido, asignar a otro turno disponible
7. actualizar `estado_grupo`
8. agregar pruebas con `70`, `71`, `700`, `701`

#### Entrega 4. Programacion academica en `CU14`

Objetivo:

- completar horarios, aulas y docentes por grupo

Tareas:

1. copiar plantilla del turno a `horarios`
2. permitir asignar docente y aula por materia del grupo
3. validar choque de aula
4. validar choque de docente
5. validar choque dentro del mismo grupo
6. dejar estados claros para programacion pendiente/completa

Estado implementado:

- asignacion manual por materia del grupo desde `Asignar docentes`
- una asignacion de docente/aula para una materia se propaga a todos los bloques semanales de esa materia dentro del grupo
- `Gestionar horarios` queda como pantalla de apoyo para consultas y ajustes puntuales por bloque
- `Gestionar grupos` solo lista grupos, genera grupos y enlaza a asignacion/programacion
- boton de programacion automatica por grupo
- seleccion automatica de docente habilitado segun especialidad/materia
- seleccion automatica de aula activa sin choque horario
- estado de grupo `PROGRAMADO` cuando todos los bloques tienen docente y aula
- estado de grupo `PENDIENTE_PROGRAMACION` cuando falta completar algun bloque

#### Entrega 5. Vistas por rol y fase

Objetivo:

- conectar cada CU a su paquete y rol correspondiente

Administrador y Coordinador Academico:

- `CU7` Configuracion academica
- implementado inicialmente en `/academico/configuracion`
- permite crear y editar materias
- permite crear y editar aulas
- permite crear y editar turnos
- permite ajustar bloques de plantillas horarias
- `CU12` Gestionar docentes
- `CU13` Gestionar grupos academicos
- `CU14` Asignar docentes a materias y grupos

Datos demo locales:

- la base SQLite local tiene postulantes demo finalizados
- la regla corregida de generacion crea grupos primero por cantidad total de inscritos/capacidad
- con `12` postulantes finalizados y capacidad `70`, la base local quedo con un solo grupo `M-001`
- la preferencia de turno solo decide el turno del grupo por mayoria, no crea grupos adicionales

Postulante:

- `CU15` Consultar grupo y horario asignado
- visible desde `INSCRIPCION_FINALIZADA`
- si no tiene grupo, mostrar pendiente de asignacion

Docente:

- `CU16` Consultar carga academica
- implementado inicialmente en `/carga-academica`
- muestra estado pendiente si el usuario docente aun no tiene ficha docente
- muestra estado pendiente si tiene ficha, pero aun no tiene horarios asignados

#### Entrega 6. Preparacion para evaluacion

Objetivo:

- no implementar evaluacion hasta cerrar consultas academicas de postulante/docente y tener carga academica clara

Siguiente plan inmediato:

1. Pulir `CU15` Consultar grupo y horario asignado.
2. Verificar que el postulante vea grupo, turno, materias, docentes, aulas y horario semanal agrupado por dia.
3. Mostrar estado pendiente si la inscripcion esta finalizada pero aun no tiene grupo.
4. Mostrar estado pendiente si tiene grupo pero faltan docentes/aulas por completar.
5. Pulir `CU16` Consultar carga academica.
6. Verificar que el docente vea sus materias, grupos, aulas, horarios y estudiantes asignados.
7. Mejorar la vista de carga academica para que sea clara por grupo y materia.
8. Quitar o corregir etiquetas `Proximo` del menu cuando la funcionalidad ya este implementada.
9. Ejecutar pruebas de `CU15-CU16`.
10. Recien despues iniciar `CU17` Registrar asistencia.

Casos posteriores:

- `CU17` Registrar asistencia
- `CU18` Registrar evaluaciones y notas
- `CU19` Cerrar registro de notas
- `CU20` Calcular resultados academicos
- `CU21` Gestionar admision por cupos
- `CU22` Publicar resultados
- `CU23` Consultar resultado final

Estos CU deben permanecer ocultos, bloqueados o como `Proximo` segun rol, fase y backend disponible.

### Decision funcional corregida para `CU18-CU23`

Estas reglas corrigen una interpretacion operativa que no coincide con el caso de uso real.

#### `CU18` Registrar evaluaciones y notas

- el docente no registra notas por bloque horario
- el docente registra notas por `grupo + materia + tipo de evaluacion`
- si una materia del mismo grupo se dicta tres dias a la semana con el mismo docente, no se cargan tres veces las notas
- para cada materia solo existen tres evaluaciones obligatorias:
  - `PARCIAL_1`
  - `PARCIAL_2`
  - `FINAL`
- no existe `RECUPERATORIO` en el flujo del CUP
- cada docente debe cargar una nota por estudiante para cada una de esas tres evaluaciones en la materia y grupo que tiene asignados

Ejemplo:

- `Matematica` del grupo `M-001` puede tener clases lunes, miercoles y viernes
- eso no genera tres registros de nota distintos para `PARCIAL_1`
- el docente de `Matematica` carga una sola planilla de `PARCIAL_1` para `M-001`
- luego una sola planilla de `PARCIAL_2`
- luego una sola planilla de `FINAL`

#### Regla de promedio por materia

La nota final de cada materia se calcula asi:

`nota_final_materia = (PARCIAL_1 + PARCIAL_2 + FINAL) / 3`

Ejemplo:

- si un postulante obtiene `50` en `PARCIAL_1`
- `100` en `PARCIAL_2`
- `70` en `FINAL`
- entonces su nota final de esa materia es `220 / 3`

#### Regla de promedio final del CUP

El promedio final del CUP se calcula con las cuatro materias base:

- `Matematica`
- `Fisica`
- `Ingles`
- `Computacion`

Formula:

`promedio_final_cup = (Matematica + Fisica + Ingles + Computacion) / 4`

Ejemplo:

- `Matematica = 80`
- `Fisica = 70`
- `Ingles = 100`
- `Computacion = 90`
- resultado final `340 / 4`

#### Regla de aprobacion del CUP

- si `promedio_final_cup >= 51`, el postulante queda `APROBADO`
- si `promedio_final_cup <= 50`, el postulante queda `REPROBADO`

#### `CU19` Cerrar registro de notas

- el cierre no se realiza por bloque horario individual
- el cierre real corresponde al acta global de notas de la gestion del CUP
- el Coordinador Academico solo puede cerrar cuando todos los docentes hayan cargado completamente sus actas
- esto significa que todos los estudiantes validos del CUP deben tener notas completas en todas las materias y en las tres evaluaciones obligatorias
- no cuentan usuarios que solo crearon cuenta o postulantes que no llegaron a la fase academica valida
- si falta una sola nota obligatoria, el acta de la gestion no se puede cerrar
- una vez cerrada el acta, ya no se pueden editar notas
- `CU20` solo puede ejecutarse despues de ese cierre global

#### `CU20` Calcular resultados academicos

- el sistema calcula primero la nota final por materia usando `PARCIAL_1`, `PARCIAL_2` y `FINAL`
- luego calcula el promedio final del CUP con las cuatro materias
- finalmente determina si el postulante queda `APROBADO` o `REPROBADO`
- este calculo solo se permite cuando el acta global de notas ya este cerrada

#### `CU21` Gestionar admision por cupos

- no todos los aprobados ingresan automaticamente
- primero se filtran los postulantes `APROBADOS`
- luego se ordenan de mayor a menor promedio final
- la asignacion respeta estrictamente los cupos habilitados por carrera
- primero se intenta asignar la carrera de primera opcion
- si ya no hay cupo, se intenta la segunda opcion
- si no hay cupo en ninguna de las dos, el postulante queda `APROBADO_SIN_CUPO`
- si existen `1000` postulantes, pero solo `500` cupos habilitados, solo ingresan los `500` mejores aprobados que logren ubicarse en primera o segunda opcion segun disponibilidad

#### `CU22` Publicar resultados

- publicar resultados no recalcula notas ni vuelve a ejecutar admision
- `CU22` solo oficializa para la gestion activa lo que ya fue resuelto en `CU20` y `CU21`
- no se puede publicar si el acta global de notas no fue cerrada
- no se puede publicar si aun no existen `resultado_academicos`
- no se puede publicar si aun no existen `admisiones`
- la publicacion debe funcionar como acta oficial de resultados de la gestion
- la publicacion corresponde a toda la gestion, no a un postulante individual
- al publicar, el sistema debe resumir al menos:
  - total de resultados publicados
  - total de `ADMITIDO`
  - total de `APROBADO_SIN_CUPO`
  - total de `REPROBADO`
- al publicar, los postulantes de esa gestion deben pasar a fase `RESULTADO_PUBLICADO`
- la publicacion no debe duplicar promedios, materias o carrera asignada por cada postulante dentro de la tabla de publicacion
- la tabla `publicacion_resultados` debe guardar el acto oficial de publicacion de la gestion y no convertirse en una copia redundante de `resultado_academicos` o `admisiones`

#### Regla de persistencia para `CU22`

La fuente oficial de cada parte del resultado debe mantenerse separada:

- `resultado_academicos` guarda:
  - promedios por materia
  - promedio final del CUP
  - estado academico
- `admisiones` guarda:
  - carrera asignada
  - preferencia usada
  - estado de admision
- `publicacion_resultados` guarda:
  - la constancia oficial de que la gestion fue publicada
  - quien publico
  - cuando publico
  - el resumen global de esa publicacion

Esto evita duplicar datos y reduce inconsistencias.

#### `CU23` Consultar resultado final

- el postulante no debe ver el resultado final oficial antes de `CU22`
- si la gestion aun no fue publicada, `CU23` debe mostrar estado pendiente de publicacion
- `CU23` debe consultar los datos ya existentes, no recalcularlos
- el postulante debe poder ver al menos:
  - sus notas finales por materia
  - su promedio final del CUP
  - su estado academico `APROBADO` o `REPROBADO`
  - su resultado de admision
  - su carrera asignada, si corresponde
  - sus carreras de primera y segunda opcion
  - la fecha oficial de publicacion
- si el postulante fue admitido, debe mostrarse si ingreso por primera o segunda opcion
- si el postulante aprobo pero no obtuvo cupo, debe mostrarse explicitamente `APROBADO_SIN_CUPO`
- si el postulante reprobo, debe mostrarse explicitamente `REPROBADO`

#### Regla de encadenamiento entre `CU22` y `CU23`

- `CU23` depende funcionalmente de `CU22`
- primero se cierra el acta global
- luego se calculan resultados academicos
- luego se ejecuta la admision por cupos
- luego se publican resultados
- recien despues el postulante puede consultar el resultado final oficial

#### Regla tecnica para la base de datos de `CU22-CU23`

`publicacion_resultados` debe ampliarse para guardar al menos:

- `gestion_academica_id`
- `publicado_por`
- `fecha_publicacion`
- `estado`
- `observacion`
- `total_resultados`
- `total_admitidos`
- `total_aprobados_sin_cupo`
- `total_reprobados`

Adicionalmente:

- debe existir una sola publicacion oficial vigente por gestion
- `CU23` debe leer principalmente desde:
  - `postulantes`
  - `resultado_academicos`
  - `admisiones`
  - `publicacion_resultados`

### Decision funcional para `CU24-CU26`

Estos casos cierran el paquete de resultados, reportes, auditoria y administracion masiva de usuarios.

#### `CU24` Generar reportes

- los reportes deben ser consultables segun el nivel de acceso del usuario
- el Administrador puede ver reportes globales del sistema
- el Coordinador Academico puede ver reportes academicos, de evaluacion, admision y postulantes
- el Docente solo puede ver reportes vinculados a su propia carga academica
- la Autoridad Academica puede ver reportes ejecutivos e institucionales
- todos los reportes deben poder exportarse en `CSV` y `XLSX`
- los reportes no deben recalcular reglas academicas; deben leer los datos oficiales ya generados por los CU anteriores
- fuentes principales:
  - `users`
  - `postulantes`
  - `grupos`
  - `horarios`
  - `asistencias`
  - `notas`
  - `resultado_academicos`
  - `admisiones`
  - `publicacion_resultados`
  - `bitacora`

Reportes minimos recomendados:

- resumen de postulantes por estado
- resultados academicos por gestion
- admision por cupos y carrera
- carga academica por docente
- actividad de usuarios desde bitacora

#### `CU25` Gestionar bitacora del sistema

- la bitacora debe registrar acciones relevantes realizadas por usuarios
- cada registro debe indicar:
  - quien realizo la accion
  - que operacion ejecuto
  - en que modulo ocurrio
  - cuando ocurrio
  - entidad afectada si corresponde
- la tabla base `bitacora` ya existe, pero debe ampliarse con columnas funcionales
- la bitacora debe poder filtrarse por usuario, rol, modulo, accion y rango de fechas
- el Administrador debe poder consultar la bitacora completa
- las acciones de importacion, publicacion, admision, calculo de resultados, cierre de notas y gestion de usuarios deben registrarse obligatoriamente

#### `CU26` Importar usuarios por lote

- la tabla base `importacion_usuarios` ya existe, pero debe ampliarse con columnas funcionales
- la importacion debe aceptar obligatoriamente `CSV` y `XLSX`
- el soporte `XLSX` se implementara usando `ZipArchive`, disponible en el entorno local, sin instalar paquetes externos
- el Administrador podra cargar usuarios vinculados a una gestion academica
- roles permitidos:
  - Administrador
  - Coordinador Academico
  - Autoridad Academica
  - Docente
  - Postulante si administracion lo requiere
- cada fila del archivo debe contener al menos:
  - nombres
  - apellidos
  - email
  - documento de identidad
  - telefono
  - direccion
  - rol
  - estado activo
- el sistema debe validar cada fila sin detener toda la importacion por un error individual
- debe registrar:
  - total de filas
  - total creadas
  - total omitidas
  - total con error
  - detalle de errores
- los usuarios creados deben recibir una contrasena temporal generada automaticamente
- para usuarios con rol `Docente`, debe crearse tambien la ficha docente basica si no existe
- toda importacion debe registrar evento en bitacora

#### Orden recomendado para implementar `CU24-CU26`

1. implementar `CU25` para tener auditoria disponible
2. implementar `CU24` usando consultas reales y exportacion `CSV/XLSX`
3. implementar `CU26` reutilizando bitacora y soporte `CSV/XLSX`

### Orden inmediato aprobado para empezar

Estado al cambiar de chat:

1. `CU7` Configuracion academica esta implementado y compactado por secciones.
2. `CU12` Gestionar docentes crea cuentas reales, entrega credenciales y permite reset de contrasena.
3. `CU13` Gestionar grupos genera grupos por capacidad total y usa preferencia de turno solo como regla secundaria.
4. `CU14` Asignar docentes asigna por materia del grupo y propaga a todos sus bloques.
5. `Gestionar horarios` existe como pantalla de apoyo de `CU13-CU14` para consulta global y ajustes puntuales.
6. La base demo local fue limpiada de grupos mal generados y quedo con `M-001` para los postulantes finalizados.
7. La siguiente tarea recomendada es pulir `CU15` y `CU16`.

Proximo arranque recomendado:

1. revisar `/grupos`, `/horarios` y `/carga-academica` desde rol Postulante
2. revisar `/carga-academica` desde rol Docente
3. ajustar UI y datos faltantes de `CU15-CU16`
4. actualizar menu si alguna opcion sigue marcada como `Proximo` indebidamente
5. ejecutar `php artisan test`
6. pasar luego a `CU17` Registrar asistencia
