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
