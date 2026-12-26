# Logros

Logros, puntos, niveles y retos entre las personas de la asociación.

## Requisitos

- GuildForge core `^3.128.0` (los textos de los módulos en la política de privacidad, desde 3.128; las fuentes de datos personales y las personas nombradas en los avisos, desde 3.120; los eventos de uso y el filtro de temporada necesitan la analítica de uso, desde 3.105; la clasificación y los reconocimientos piden al core qué perfiles puede ver cada persona con `VisibleProfilesOrFailInterface::amongOrFail()`, que distingue un fallo de «nadie», desde 3.95; los retos para socios necesitan `AssociationMembersAmongInterface`, desde 3.88)
- PHP >= 8.5, Laravel >= 13, Filament 5

El core rechaza el módulo si no se cumplen (`module.json` → `requires`).

## Qué hace

- **Catálogo de logros** que se conceden solos con lo que cada persona hace en la asociación, a partir del registro de actividad, o a mano y en lote desde el panel, con su historial. Pueden ser secretos, repetirse cada temporada, pedir rachas de meses seguidos o contar personas distintas (comunidad).
- **En la web**: la sección «Logros» del perfil público, el contador del perfil, hasta tres insignias destacadas junto al nombre (perfil, tarjeta y foro), la página `/logros` con la rareza de cada logro y la pestaña «Logros» de los ajustes de la cuenta.
- **Avisos**: en la campana, de lo que cada persona consigue y, si la persona quiere, un resumen mensual de sus logros raros y de retos para quien puede ver su perfil.
- **Puntos, niveles y clasificación**, apagados de partida.
- **Retos de la asociación**: objetivos entre todas las personas con un logro de recompensa, apagados de partida.
- **Guías de ayuda** para la web y el panel (ver «Guías de ayuda»).

La sección «Reconocimientos» de los ajustes ya tiene su interruptor y su plazo, pero todavía no hay nada que los use.

## Privacidad

Quien juega con alguien consigue sus logros a la vez. Todo lo que ven los demás está pensado para que nadie pueda deducir con quién jugó una persona, en qué mesa o a qué evento fue. Son decisiones del producto, y cada sección de abajo cuenta cómo se cumplen:

- **Solo totales.** Quién jugó una partida, fue a un evento o hizo una reserva no es público, así que los logros, los puntos y los retos solo dan totales («10 partidas»), nunca la cosa concreta.
- **Los secretos ajenos solo se cuentan.** A quien no tiene un logro secreto de otra persona solo le llega cuántos tiene, y no le suman a sus puntos, salvo los que el dueño destaca.
- **Fechas con mes y año.** El dueño ve el instante; los demás, el mes de la zona de visualización.
- **La foto de cada noche.** Lo que ven los demás (lista, contador, destacadas, puntos, nivel, clasificación y rareza) sale de la foto que se toma cada noche a las 03:30. Lo que solo quita cosas se aplica al momento.
- **Mentor, por meses cerrados.** Los demás ven una concesión de Mentor solo cuando ha terminado su mes en la zona de visualización: la del 20 de noviembre, desde la foto del 1 de diciembre (ver «Mentor»).
- **Resumen mensual.** A los demás los logros les llegan solo en el resumen del día 1, con el mes y el nombre.
- **Retos.** Duran al menos 28 días; los de socios se enseñan con el recuento de la noche y la lista de quién los consiguió solo crece el día 1 de cada mes.

## Datos personales

El módulo implementa el contrato de datos personales del core (#75, `docs/modules/personal-data.md` del core) con cinco fuentes en `src/Infrastructure/PersonalData`. El lector del core las llama para la copia de datos y para anonimizar, dentro de su transacción. No hay invitados ni emails: todo va por cuenta, así que no hay plazos que aplicar.

| Fuente | Tablas | Al borrar |
|---|---|---|
| `achievements.activity` | `achievements_facts`, `achievements_mentor_decisions` | Se borran. Donde la cuenta era mentora, la decisión se queda sin nadie |
| `achievements.challenges` | `achievements_challenge_contributors`, `_audience`, `_listed`; `created_by` y `closed_by` de `achievements_challenges` | Se borran y se vacían. Los totales se quedan hasta el siguiente recuento |
| `achievements.grants` | `achievements_grants`, `achievements_pending_notices`, `achievements_grant_log` | Se borran. El historial se queda sin cuenta ni motivo. El id de quien concedió o retiró se queda: ya no lleva a nadie |
| `achievements.preferences` | `achievements_preferences` | Se borra |
| `achievements.recognitions` | `achievements_recognitions`, `achievements_recognition_prompts` | Se borran, dados y recibidos, con sus avisos |

- **La copia no señala a otras personas.** De Mentor (y de un logro que ya no existe) solo dice el mes, y va al principio de su mes: el día, su sitio en la lista o el id de la concesión llevarían a la primera partida de alguien. Quien ha dado la bienvenida a alguien lee a cuántas personas, y quien era nuevo, que su primera partida se revisó. Un reconocimiento recibido dice el tipo y el mes, y uno dado no dice a quién. Quien es del equipo lee qué concedió o retiró, nunca a quién ni el motivo.
- **El historial de lo retirado va por meses.** Lo que concedió una regla y luego se retiró dice solo el mes, cuente lo que cuente ahora el logro: cuando nadie lo tiene, el equipo puede cambiar su métrica.
- **Nada borrado vuelve.** Lo que se guarda sobre una cuenta la toma antes con un bloqueo compartido y comprueba que sigue sin anonimizar (`LiveAccounts::among()`). La excepción es `actor_id`, quien concede o retira: se guarda sin esa comprobación, porque se conserva a propósito y ya no lleva a nadie.
- **Un solo orden de bloqueo: cuentas, reto y filas.** Las cuentas y los retos se toman por orden de id. El borrado va igual, y eliminar un reto toma su fila y después las de la gente, así que no se esperan en círculo. Código nuevo que escriba sobre una cuenta hace lo mismo.
- **`achievements_subject_locks` no se borra.** En `core.account` y `core.profile-completed` el id de la actividad es el de la cuenta, que al anonimizar ya no lleva a nadie. Quien relee una actividad toma esa fila antes que las cuentas, así que borrarla con la cuenta tomada crearía una espera en círculo.
- **Una tabla o una columna nueva** hace fallar `ActivityPersonalDataSourceTest` hasta que se dice qué fuente la cubre o por qué no guarda nada de nadie.
- **Avisos que nombran a personas** (#81). `AchievementsAnnouncedNotification` declara la cuenta de cada persona nombrada (`namedPeople`), y `RecognitionReceivedNotification`, la de quien reconoce (`actorId`). Ninguna categoría del módulo va por correo, así que no hay líneas de resumen diario.

### Política de privacidad

Lo que la política de privacidad del sitio dice de los logros está en `src/Infrastructure/Legal/AchievementsPolicyPieces.php` (contrato del core `docs/modules/privacy-policy-pieces.md`), solo en castellano y sin `lang/`. **Si cambia qué datos se guardan, cuánto tiempo o quién los ve, hay que repasar ese texto en el mismo cambio.** `tests/Feature/Legal/PrivacyPolicyPiecesTest.php` compara sus frases con lo que hace el código.

## Registro de actividad

Los logros se calculan con lo que cuentan las fuentes de actividad del core (`docs/modules/activity-sources.md`): quién jugó o dirigió una partida, quién organizó un torneo, quién fue a un evento… El módulo guarda una copia, cosa por cosa, en la tabla `achievements_facts`: una fila por fuente, cosa, persona y papel, con el tipo de actividad, cuándo fue (en la zona de almacenamiento), sus atributos (`{"game_system": {"id": "pf2", "label": "Pathfinder 2"}}`) y el puesto si lo hay.

- **Al momento.** Cuando una fuente avisa de un cambio (`ActivityRecorded`), un listener en cola vuelve a leer esa cosa con `ActivityReaderInterface::facts()` y sustituye sus filas. Si la fuente falta o falla, no se toca nada: solo una respuesta leída cambia el registro, y el lector del core ya avisa una vez al día. Si falla, el listener lo vuelve a intentar más tarde (3 intentos en total); si falta, no.
- **Una cosa cada vez.** La lectura y la escritura de cada cosa se hacen con su bloqueo (tabla `achievements_subject_locks`, una fila por cosa), así que un aviso y un recálculo de la misma cosa nunca se mezclan, aunque la cosa aún no tenga hechos.
- **Aviso al evaluador.** Tras cada lectura correcta de una cosa, y tras cada página del recálculo, se lanza `AchievementFactsChanged` (evento interno del módulo) con las personas de antes y de ahora, haya cambiado algo o no: el evaluador las vuelve a mirar, y conceder dos veces no concede nada.
- **Tipos apagados.** Un tipo de actividad apagado en los ajustes se sigue registrando; solo deja de evaluarse. Al volver a encenderlo desde la página de ajustes, los logros se evalúan otra vez para todo el mundo con el registro, en cola y sin avisos.
- **Cuentas.** Al anonimizar una cuenta se borran todos sus hechos (ver *Datos personales*), y el lector del core ya no los devuelve. Al escribir, además, se descartan los hechos de cuentas ya anonimizadas. Las cuentas desactivadas conservan sus hechos: la rareza y la clasificación las dejan fuera.

## Catálogo de logros

*Personas → Logros* (orden 50), con la política `AchievementPolicy`: `achievements.view_any`, `manage` o `grant` para ver la tabla, `achievements.manage` para crear, editar y borrar. Quien no gestiona el catálogo abre cada logro en su página de ver (un secreto, nunca). Cada logro tiene nombre (60 caracteres), descripción (200), icono y color de las listas cerradas del core (`ProfileBadgeIcons::NAMES`, `ProfileBadgeColour`), imagen opcional, puntos, secreto, activo y una regla. Tabla `achievements_catalogue` (el prefijo del módulo es obligatorio).

- **Imagen.** Se sube a Cloudinary por el disco `images`, en `achievements/badges/<año>/<mes>/`, o se elige de la biblioteca de medios. La fuente de medios `achievements.badge-image` reclama esa carpeta; el modelo libera la imagen sustituida o borrada a través del core. La fuente declara `ShowsMediaPreviews`, así que la biblioteca enseña las insignias, salvo la de un logro secreto: su uso se titula «Logro secreto» y está oculto (`isHidden()`), con un marcador en lugar de la miniatura y sin ofrecerse en «Elegir de la biblioteca». Al marcar o desmarcar el secreto se refresca el uso. Es una protección contra destripes para el equipo que abre la biblioteca (`media.view_any`), no un control de acceso: el fichero sigue siendo público en Cloudinary, y el borrado no cambia. Tras instalar o actualizar el módulo, las insignias siguen ocultas hasta la siguiente sincronización de la biblioteca.
- **Secretos.** A quien no lo tiene, un logro secreto del dueño no se le enseña uno a uno: la sección solo dice cuántos hay (`secretCount`, «Y 2 logros secretos»), sin fecha, rareza ni posición, porque las concesiones de una misma tanda comparten segundo y una fecha ataría el secreto a uno revelado en otro sitio (y a la partida o el evento de detrás). El dueño ve los suyos. Destacar un secreto es enseñarlo a todo el mundo; si un logro destacado pasa a ser secreto, `ForgetFeaturedWhenMadeSecret` lo quita de las destacadas de todo el mundo. En `/logros` y en lo que le falta al dueño, los enmascarados no llevan id ni fecha.
- **Estado.** La columna *Estado* dice si el evaluador mira el logro y, si no, por qué: *Activo*, *Desactivado*, *Solo a mano*, *Regla no válida*, *Sin fuente* (ningún módulo activo informa de su tipo), *Tipo apagado*, *Secretos apagados*, *Temporadas apagadas* o *Comunidad apagada*. Es la misma decisión que toma el evaluador (`AchievementStatusRule`).
- **Borrar** solo se ofrece mientras nadie tiene el logro (`AchievementPolicy::delete()`, y la clave ajena `restrictOnDelete` en la base de datos), y pide una casilla. Un logro que alguien tiene solo se desactiva.

### La regla

JSON versionado en la columna `rule`, leído por `AchievementRule::tryFrom()`:

```json
{"version": 1, "metric": "count", "kind": "game_session",
 "filters": {"role": "player", "attribute": {"key": "game_system", "value": "<id>", "label": "Pathfinder 2"}, "placement_max": 3},
 "threshold": 10, "window": {"type": "all_time"}}
{"version": 1, "metric": "distinct", "kind": "game_session", "key": "game_system", "threshold": 3}
{"version": 1, "metric": "years", "basis": "account", "threshold": 5}
{"version": 1, "metric": "people", "kind": "game_session", "filters": {"role": "director", "with_role": "player"}, "threshold": 20}
{"version": 1, "metric": "recognitions", "filters": {"type": "<id del tipo>"}, "threshold": 10}
{"version": 1, "metric": "mentor", "threshold": 1}
{"version": 1, "metric": "manual"}
{"version": 1, "metric": "count", "kind": "game_session", "threshold": 10, "window": {"type": "season"}}
{"version": 1, "metric": "count", "kind": "game_session", "threshold": 1, "window": {"type": "streak", "months": 3, "per_season": true}}
{"version": 1, "metric": "manual", "window": {"type": "season"}}
```

- `count`: cosas (tipo de fuente + id) del tipo de actividad en las que la persona tiene un hecho que pasa todos los filtros; varios papeles en la misma cosa cuentan una vez. `placement_max` deja fuera los hechos sin puesto.
- `distinct`: valores distintos del atributo `key` entre esos hechos.
- `years`: `account`, años completos desde el primer hecho de tipo `account`, contados en la zona de visualización; `membership`, cosas de tipo `membership_year`.
- `people` (comunidad): personas distintas con las que se coincidió en cosas del tipo de actividad, solo `game_session`, `campaign`, `tournament` y `event`. `filters.role` es el papel propio y `filters.with_role`, el de las demás: solo `player` o `director` (otro papel deja la regla ilegible); sin ellos, cualquiera. Nadie se cuenta a sí mismo.
- `recognitions`: reconocimientos recibidos, de cualquier tipo o del de `filters.type`, dados antes del día 1 del mes en curso en la zona de visualización (el corte de los totales del perfil). Se evalúa el día 1 de cada mes (`achievements:recognitions`, 00:30) y se avisa entonces. Sin ventana.
- `mentor` (comunidad): personas cuya primera partida (`game_session`) como `player` dirigió la persona (`director`). Solo lleva `threshold` y la ventana de siempre; solo la evalúa el lote de la noche (ver «Mentor»).
- `manual`: nunca se concede solo.
- La lectura nunca lanza excepciones, y lo que no entiende deja la regla **ilegible**, nunca «cumplida por todo el mundo»: otra versión, una métrica, tipo, papel, base o ventana desconocidos, una clave inesperada, un valor del tipo equivocado o fuera de rango. Un logro con la regla ilegible no se evalúa y se avisa una vez al día.
- `window` (`RuleWindow`) dice qué hechos cuentan. Sin ella, o con `all_time`, todos, y el logro se concede una vez. Con `season`, solo los de una temporada (un año natural en la zona de visualización), y se concede una vez en cada temporada en que se cumpla. Con `streak`, `months` meses naturales seguidos (de 2 a 36) con al menos `threshold` cosas cada uno; un mes sin ellas corta la racha. Se concede una vez, o una vez por temporada con `per_season` (la racha no pasa de una temporada a la siguiente, y entonces tiene 12 meses como mucho). La racha solo vale para `count`, los años nunca tienen ventana y un logro `manual` puede ser por temporada (se concede a mano una vez cada año).
- Sitio para lo que viene: una métrica o una ventana nuevas llegan con la versión que las lee. Para las anteriores, una regla que las use es ilegible, como lo es una ventana de temporada o de racha para las versiones de antes de ellas. Los retos no usan esta regla: tienen la suya (ver «Retos de la asociación»).
- `filters.attribute.label` es solo el nombre del valor al guardar, para el panel; no interviene en la evaluación.

El formulario construye la regla con los tipos que ofrecen las fuentes activas ahora (más el del logro que se edita, marcado «sin fuente») y con los atributos y valores que ofrecen (`OffersActivityAttributes`). *Cuándo cuenta* (siempre, por temporada o racha de meses seguidos, con sus meses y si va *Dentro de cada temporada*) sale mientras *Temporadas y rachas* está encendido, y siempre en un logro que ya tiene una ventana, para poder verla y quitarla. Una combinación que `AchievementRule` no lee se rechaza al guardar.

### Temporadas y rachas

Una temporada es un año natural en la zona de visualización: la clave de la concesión es el año (`Season`, «2027»), y en pantalla «Temporada 2027». El día, el mes y el año de un hecho salen de su fecha en la zona de visualización, nunca del instante guardado: una partida a las 23:30 del 31 de diciembre en Madrid es de esa temporada aunque se guarde como las 22:30 UTC, y los meses de una racha siguen el calendario de Madrid también con el cambio de hora. La temporada en curso es la de hoy en esa zona (`SeasonClock`, con `TimezoneServiceInterface::today()`).

- **Evaluación.** El evaluador pregunta a una regla por temporadas (`RuleEvaluator::seasons()`) por cada temporada en la que la persona tiene un hecho que pasa sus filtros, hasta la actual, y concede cada una que se cumpla y no tenga (ni se le haya retirado). Un recálculo concede también las temporadas pasadas, en silencio. Una racha se cumple cuando una serie de meses llega a `months`; el momento es el del hecho que completó el último mes, y sobre él se decide si se avisa.
- **Lo concedido se queda.** Si una fuente publica de nuevo una cosa sin la persona, el registro cambia y el progreso se recalcula, pero la concesión de esa temporada se conserva.
- **A mano y en lote.** Un logro por temporada se concede para la temporada elegida; «ya lo tiene» quiere decir «ya lo tiene esa temporada». La columna *Personas* del catálogo cuenta personas distintas, no concesiones. Las tablas de concesiones y el historial tienen la columna *Temporada* (desde `xl`; en pantallas más estrechas, en *Ver detalles*).
- **Elegir la temporada.** Conceder a mano y en lote un logro por temporada pide la temporada: la actual (por defecto) o la anterior, para lo que se hizo justo antes de cambiar de año (`SeasonClock::choices()`). El diálogo de lote dice «Para la temporada N» antes de confirmar. El lote decide la temporada una sola vez por petición y la usa para todo (quién ya lo tiene y qué se concede), así que nunca se parte en Nochevieja; también comprueba por sí mismo que las temporadas estén encendidas (`SeasonUnavailable`).
- **La ventana no cambia con titulares.** En cuanto alguien tiene el logro, *Cuándo cuenta* (siempre, por temporada o racha) y *Dentro de cada temporada* quedan bloqueados en el formulario, y el servidor rechaza el cambio (`AchievementRuleForm::windowLocked()`): las concesiones de un logro por temporada guardan su año y las de los demás no. Los meses de una racha sí pueden cambiar, como un umbral. Para otra ventana se crea otro logro.
- **Retirar** una temporada no toca las demás, y esa temporada no vuelve sola.
- **Apagado.** Con *Temporadas y rachas* apagado, las reglas con temporada o racha no se evalúan (estado *Temporadas apagadas*), tampoco se conceden a mano, no se ofrecen en `/logros` ni en lo que le falta al dueño, y lo ya concedido se conserva y se enseña con sus temporadas. Al volver a encenderlo, todos los logros se evalúan de nuevo, en silencio.

## Logros de comunidad

Las reglas `people` y `mentor` cuentan a otras personas, así que no salen de los hechos de la persona sino de `CommunityMetricsInterface` (`LedgerCommunityMetrics`):

- **Solo números.** Lo que sale de ahí son números e instantes, nunca quiénes son esas personas: ni el logro, ni el progreso («7 de 10»), ni los avisos las nombran.
- **Consultas agregadas.** `AchievementFactRepositoryInterface::firstMeetings()` agrupa sobre `achievements_facts` por bloques de 500 cuentas, nunca cuenta a cuenta. No necesita índice propio: los hechos de la persona salen del índice (`user_id`, `kind`, `occurred_at`) y los de las demás, de la clave única (`source_type`, `subject_id`, `user_id`, `role`), que ya lleva el papel. El evaluador hace una consulta por forma de regla y bloque, y la comparten las reglas que cuentan a las mismas personas con otro umbral.
- **Quién cuenta.** Las cuentas anonimizadas (y las borradas del todo) no cuentan, también en el rato que pasa hasta que el registro olvida sus hechos. Las desactivadas y las que ocultan sus logros siguen contando.
- **Caché y fallo cerrado.** El progreso del perfil se guarda 5 minutos por cuenta (`achievements:community:v1:<id>`). Se olvida con cada `AchievementFactsChanged` de esa cuenta y, al anonimizar una cuenta, en todas las que compartían algo con ella. Si el registro no se puede leer, el progreso no se enseña y se avisa una vez al día (`community_unavailable`); nunca se enseña un 0. Al conceder no hay caché: si el registro falla, la evaluación lanza la excepción y el listener o el job se repite, sin conceder nada.
- **Permanentes.** Si el número baja al recalcular, la concesión se queda.
- **Interruptor.** Con **Logros de comunidad** apagado, estos logros salen como «Comunidad apagada» y no se evalúan. Al volver a encenderlo se evalúa a todo el mundo, sin avisos (los de Mentor, en el lote de esa noche).

### Mentor

`mentor` cuenta a las personas cuya primera partida como jugador dirigió la persona (#24). Es una excepción aceptada a la regla de privacidad de las fuentes de actividad (`security.md` del core → Activity sources, decidida el 2026-11-23): quien dirige puede deducir que alguien de su mesa era nuevo. Para que no diga más que eso:

- **Solo en el lote de la noche.** `EvaluateAchievementsJob(silent: false, onlyNightly: true)`, programado a diario a las 03:00 en la zona de visualización (`achievements:mentors`), antes de la foto de las 03:30. `MetricType::isNightly()` lo aparta de cualquier otra evaluación: ni al cambiar hechos (`evaluate()`), ni al guardar un logro, encender un ajuste, habilitar un módulo o recalcular. Solo `evaluateEverybody(onlyNightly: true)` lo evalúa.
- **Recién llegado** es quien juega su primera `game_session` con el papel `player`, aunque antes haya dirigido. Las campañas (`campaign`) no cuentan como partida; una sesión de campaña sí, con quien la dirige y quien hereda la dirección de la campaña. Quien dirige con el nombre oculto llega como `player` (así lo informa game-tables): nunca es mentor, y si esa es su primera partida como jugador, cuenta como recién llegado de quien dirigía a la vista.
- **Gracia de 14 días.** Solo cuentan primeras partidas de hace más de `MentorRule::GRACE_DAYS` (= `AnnouncementWindow::ACTIVITY_DAYS`). Una mesa completada tarde llega antes de decidir.
- **Decidido una vez** (#37). El lote, antes de evaluar, escribe en `achievements_mentor_decisions` una fila por recién llegado cuya primera partida pasó la gracia (`MentorDecisionsInterface::decide()`): clave `newcomer_id`, `mentor_id` (nulo si no hubo mentor) y `decided_at`. Un recién llegado decidido no se vuelve a decidir: si luego aparece una mesa anterior o la primera deja de contar, nadie más es su mentor. El logro y el progreso del dueño cuentan solo desde esa tabla, así que el progreso sube con el lote, no antes.
- **Fecha del lote.** Se concede con la hora del lote, nunca con la de la partida. El instante que cuenta la regla es cuándo se decidió (`MentorRule::decidedAt()`, partida + 14 días): con él decide `AnnouncementWindow` si se avisa. Una primera partida de las últimas semanas llega con el aviso agrupado de siempre al dueño (y, si es raro, en el resumen mensual); una antigua, en silencio.
- **Un mentor por persona nueva** (`MentorRule::mentor()`): con dos primeras partidas a la misma hora, ninguno; con una sola persona en la dirección (que no sea la propia), esa; con varias, la que además tiene el papel `creator` en esa mesa, y si ninguna o más de una lo tiene, ninguno. Elegir por id sería una lotería y dar el logro a todas rompería «un mentor por partida».
- **Consultas.** `MentorDecisionRepositoryInterface::undecidedNewcomers()` recorre por bloques de 500 a quien jugó y no tiene decisión, y `AchievementFactRepositoryInterface::firstFacts()` saca la primera partida de cada uno con quién la dirigió y quién la creó (subconsulta correlacionada sobre el índice `achievements_facts_first_fact_index`: `user_id`, `kind`, `role`, `occurred_at`). El evaluador no lee los hechos de nadie para las reglas de comunidad.
- **Primera noche.** Una decisión es definitiva, así que el lote no decide nada mientras alguna fuente de `game_session` ofrecida ahora no se haya recalculado entera una vez (`achievements:recalculate` sin `--dry-run`, que lo apunta en `achievements_recalculations`); hasta entonces avisa una vez al día (`mentors_waiting_for_recalculation`). Sin ninguna fuente de partidas, tampoco decide.
- **Carrera con la anonimización.** `record()` lee las cuentas con bloqueo compartido en la misma transacción: una anonimización que empieza mientras espera a que se escriba, y borra o vacía después lo escrito; una ya hecha se ve, así que su recién llegado no se escribe y su mentor queda como nadie. `firstFacts()` tampoco cuenta como director ni como creador a una cuenta anonimizada, aunque el registro aún no haya olvidado sus hechos.
- **Lo decidido no cambia por anonimizar.** Una decisión tomada antes de una anonimización se queda como estaba (con el lado anonimizado vacío); una tomada después ve la mesa sin esa persona, como si no hubiera estado. Por ejemplo, con dos directores y el creador anonimizado: a quien ya estaba decidido no le pasa a nadie, y a quien se decide después le toca el otro director, porque es el único que queda. Es lo que da borrar a alguien: nadie puede saber después que estuvo.
- **Anonimizar.** De un recién llegado, se borra su decisión, y no se vuelve a decidir porque las cuentas anonimizadas nunca salen en la lista; de un mentor, sus recién llegados se quedan decididos sin mentor, para que nadie más lo sea (`forgetAccount()`). Un recién llegado anonimizado o borrado ya no cuenta. Las cuentas desactivadas siguen contando, como en `people`.
- **Idempotente.** Volver a evaluar no duplica: la concesión es única por cuenta y logro, y la decisión, por recién llegado. Como todas, la concesión es permanente.
- **Meses cerrados** (#37). Una concesión de Mentor llega un tiempo fijo después de la primera partida del recién llegado (la partida, los 14 días y el lote), así que vista al día siguiente se podría emparejar con la «Primera partida» de alguien dos semanas antes. Por eso los demás solo la ven cuando su mes ha terminado en la zona de visualización: cuenta si `granted_at` es anterior a las 00:00 del día 1 del mes de la foto (`ShownToOthersRule`), además de ser anterior a la foto. Así todos los recién llegados de un mes quedan iguales. Vale para todo lo que ven los demás: la lista, el contador, los destacados, los puntos y el nivel, la clasificación, la rareza y el número de personas del panel para quien no ve las concesiones. En SQL lo aplica `ShownToOthersGrants`, que lee la métrica de la regla guardada; en PHP, `ShownToOthersRule::byClosedMonths()` lee esa misma métrica (`Achievement::$showsByClosedMonths`), así que los dos coinciden también con una regla ilegible, y un logro que no está en el catálogo leído se retiene igual. Una regla tiene este trato si `AchievementRule::showsByClosedMonths()` (hoy, solo `mentor`). El dueño ve lo suyo en vivo, como siempre, salvo los destacados, que para todo el mundo salen de la foto. Como lo que se retiene depende de la métrica, la métrica de un logro que ya tiene alguien no se puede cambiar (`AchievementRuleForm`, también en el servidor).
- **Lo que ven los demás**, además: solo que lo tiene, con mes y año, y nada si oculta sus logros. El progreso solo lo ve el dueño.

## Concesiones

Tabla `achievements_grants`: cuenta, logro, temporada (el año, en los logros por temporada; nula en los demás), `granted_at`, origen (`rule`, `manual`, `bulk` o `challenge`), quién la hizo (`actor_id`) y `silent`. Única por cuenta, logro y temporada (`season_key`, `''` sin temporada, porque dos NULL nunca chocan en un índice único).

- Se concede solo a través de `AchievementGranterInterface::grant(NewGrant)`. Lo ya concedido no se vuelve a conceder (`INSERT … ON CONFLICT DO NOTHING`, así que dos trabajos a la vez escriben una fila), ni a una cuenta que no existe o está anonimizada (se lee con bloqueo compartido), ni a un logro borrado.
- Cada concesión nueva lanza `AchievementGranted` (ids, origen, `silent`) cuando su transacción se confirma; nunca dentro de la red de seguridad de la impersonación.
- **Nunca se retira sola**: el evaluador solo añade y un logro con titulares no se puede borrar. Retirarla a mano (`AchievementGranterInterface::revoke()`, con motivo obligatorio) es la única forma de quitarla; lanza `AchievementRevoked` (ids) tras el commit.
- **Lo retirado no vuelve solo.** `grant()` rechaza una concesión por regla, por reto o en lote si la última entrada del historial de esa cuenta y ese logro es una retirada. Solo una concesión a mano la devuelve. El evaluador tampoco la cuenta, ni en un `--dry-run`. `revoke()` y el borrado de datos bloquean primero la fila de la cuenta y después la concesión, y `grant()` la tiene con un bloqueo compartido mientras lee el historial: una concesión que corre a la vez que una retirada o espera y la ve, o termina antes y la retirada se la lleva.
- Al anonimizar una cuenta se borran sus concesiones y los avisos que esperaban.

### A mano y en lote

En el panel, con `achievements.grant` (`AchievementPolicy::grant()` y `revoke()`). Un logro secreto solo lo concede o retira quien también gestiona el catálogo, y uno desactivado se puede retirar pero no conceder.

- **En el logro** (página de ver o de editar): *Personas que lo tienen*, con **Conceder** (una cuenta por su nombre, motivo opcional y si se avisa), **Conceder en lote** y **Retirar** en el menú **⋯** de cada fila; debajo, *Historial de concesiones*.
- **Cuentas que se pueden ver.** Desde el logro solo se encuentran, se eligen y se retiran cuentas que quien concede puede ver (`UserPolicy::view()`, lo mismo que pide la ficha de la cuenta). Las demás salen como «Cuenta oculta», en *Personas que lo tienen* y en el historial, y la búsqueda por nombre (`name` o `display_name`) solo se ofrece con `users.view_any`.
- **En la ficha de la cuenta** (*Personas → Usuarios*): *Logros* y *Historial de logros*, al final de la página. El core no tiene un hueco para módulos ahí, así que se cuelgan del render hook `PAGE_END` de Filament con alcance a `EditUser` (`AccountAchievementsHook`), como dos componentes Livewire (`AccountAchievements`, `AccountGrantLog`) que comprueban el acceso en cada petición (`AccountGrantsAccess`: `achievements.grant` o `manage`, y poder ver la cuenta).
- **Retirar** pide un diálogo con motivo obligatorio y una casilla.
- **En lote** (`BulkGrantInterface`), solo con *Concesión en lote* encendida. Se elige una cosa de una fuente de actividad entre las más recientes del registro, descrita con `ActivityReaderInterface::describe()` para quien concede (lo que no le enseña no aparece ni se puede conceder), y un papel; se concede a quien lo tuvo según `facts()` del lector, solo si el resultado es `Read`. Dos pasos: qué, y después cuántas personas, el aviso (en silencio o con aviso) y una casilla. Con `GrantSource::Bulk`, de 100 en 100 personas (`PER_BATCH`), cada tanda en su transacción: si una falla (un deadlock, por ejemplo), lo concedido en las anteriores se queda y el resultado es `Partial`, con cuántas se concedieron; repetir no concede dos veces. Con más de 1000 personas (`MAX_PEOPLE`) no se concede nada (`TooMany`). El selector busca entre las 200 cosas más recientes del registro de ese tipo (`RECENT_SUBJECTS`). Falla cerrado: ajustes leídos con `readStrictly()`, logro activo, cosa visible y hechos leídos; si algo falla, no se concede nada.
- **Quién ve el lote.** El diálogo da números (`BulkGrantCountDTO`: personas, ya lo tenían, se les retiró, concedidos), pero después *Personas que lo tienen* y el historial nombran a quienes lo recibieron, es decir, a quien participó. **Quien concede en lote ve a quién se lo concede, es decir, quién participó en esa partida, evento o reserva. Lo mismo vale para quien gestiona el catálogo, que también ve titulares e historial. Da `achievements.grant` o `achievements.manage` solo a quien ya puede ver esas participaciones en su módulo.** (Decisión del producto: el equipo sí ve a quién se concedió algo en lote.)
- **Impersonación en modo «Solo mirar»**: todas estas acciones se rechazan (comportamiento por defecto del core; ninguna está marcada como de lectura).

### Historial

Tabla `achievements_grant_log`, de solo lectura en el panel: logro (y su nombre, que se conserva si el logro se borra), cuenta, quién (`actor_id`, nulo para las reglas), acción (`granted` o `revoked`), origen (`rule`, `manual`, `bulk`, `challenge`; una retirada siempre es `manual`), temporada y motivo (500 caracteres). Se escribe en la misma transacción que la concesión o la retirada, también para las concesiones por regla.

Al anonimizar una cuenta, sus entradas se quedan **sin la cuenta y sin el motivo** (que se escribió sobre esa persona): así sigue constando lo que hicieron otras personas al conceder o retirar, sin nada que la identifique. Las entradas en las que la cuenta anonimizada fue quien concedió o retiró se quedan como están.

## Evaluador

`AchievementEvaluatorInterface` concede lo que el registro dice que ya se cumple:

- Escucha `AchievementFactsChanged` en cola, después del commit, y evalúa solo las cuentas que trae; en silencio si viene de un recálculo.
- Mira solo los logros activos con una regla legible y no manual, cuyo tipo tiene una fuente activa y está encendido en los ajustes (y los secretos, solo con los logros secretos encendidos).
- **Falla cerrado.** Lee los ajustes con `readStrictly()`, que distingue «nunca guardados» (valores por defecto) de «no se pudieron leer» (tabla inaccesible o un valor que no es un objeto JSON). Si no puede leerlos no evalúa nada, avisa una vez al día y el trabajo se reintenta; tras el último intento falla y queda en `failed_jobs`. Los ajustes se leen clave a clave: un `metric_kinds` mal formado apaga todos los tipos, un interruptor de tipo que no es booleano apaga ese tipo y un `secrets` mal formado queda apagado; se avisa una vez al día.
- **Avisos.** Una concesión se anuncia solo si la evaluación no es silenciosa y la regla se acaba de cumplir (`AnnouncementWindow`, sobre `RuleEvaluator::metAt()`): el hecho que alcanzó el umbral es de los últimos 14 días, o el aniversario cayó en los últimos 2 días de la zona de visualización. Lo que se cumplía antes se concede en silencio, venga de donde venga la evaluación (un recálculo que no llegó a correr, un tipo encendido de nuevo).
- Crear un logro, cambiar su regla, activarlo o cambiar si es secreto lo evalúa para todo el mundo con el registro, en cola y en silencio. Encender de nuevo un tipo de actividad o los logros secretos en los ajustes evalúa todos los logros.
- Habilitar un módulo (`ModuleEnabled`) evalúa en silencio los logros de los tipos que ofrecen sus fuentes. Si el tipo de un logro tiene una fuente registrada pero no disponible ahora, el trabajo se reintenta con espera (4 intentos) y después termina sin fallar.
- `EvaluateAchievementsJob` es único mientras espera (mismos logros, módulo, silencio y alcance) y tiene un tiempo máximo de 15 minutos.
- Los años de cuenta cambian solo con la fecha y se cuentan por fechas de calendario en la zona de visualización: cada noche se evalúan para todo el mundo y solo se anuncian los aniversarios de los últimos días.

### Recalcular el historial

Hay que ejecutarlo **una vez después de instalar el módulo**, para registrar lo que pasó antes, y siempre que una fuente haya faltado o fallado durante un tiempo:

```bash
php artisan achievements:recalculate
```

- Recorre `history()` de cada fuente activa, página a página. `--source=game-tables.session` recorre solo esa fuente.
- La página solo indica qué cosas han cambiado: si una no coincide con lo guardado, se vuelve a leer con `facts()` con su bloqueo, y se guarda lo que diga.
- Al terminar un historial leído entero, cada cosa guardada que no aparecía se vuelve a leer con `facts()`. Solo se retira si su fuente responde que ya no tiene hechos; una cosa que terminó durante el recorrido se queda.
- Una fuente se para sin retirar nada si una página o una de esas lecturas falla, si el historial vuelve a una página ya leída o si pasa de 5000 páginas. Lo ya leído se guarda.
- Se puede repetir: una segunda pasada no cambia nada. No envía avisos: lo que conceda más adelante será en silencio.
- `--dry-run` cuenta lo que cambiaría sin escribir nada.
- Las cuentas afectadas se evalúan después, en cola y en silencio: lo que conceda no avisa a nadie.
- `--achievement=<id>` evalúa un logro para todo el mundo con el registro tal como está, sin leer las fuentes, y en silencio: después de crear un logro o cambiar un umbral (el panel ya lo hace solo). `--user=<id>` evalúa una sola cuenta; las dos juntas, un logro para una cuenta. No se combinan con `--source`. Con `--dry-run` cuentan lo que concederían.
- Al terminar muestra, por fuente, cuántas cosas ha leído, cuántas ha actualizado y cuántas ha retirado. Sale con error si alguna fuente no se ha podido leer entera.

## En el perfil y en `/logros`

El perfil lo dibuja el core, y solo después de que su regla de acceso (`ProfileAccessRule`) deje ver el perfil a quien mira: el módulo nunca decide eso. Decide lo que dejan ver las elecciones de la persona y los secretos, en `AchievementShowcaseInterface` (`scoped`), que leen la sección, el contador y las insignias:

- **Sección `achievements.badges`** (columna principal, orden 20, encendida por defecto). Los logros conseguidos con su rareza: el dueño los ve del más reciente al más antiguo, con su fecha; los demás, por mes y nombre, solo con mes y año (ver «Fecha por meses para los demás»). El dueño ve además los que le faltan y aún puede conseguir (con fuente y encendidos, o solo a mano), con su progreso («7 de 10», `RuleEvaluator::value()` frente al umbral) mientras **Progreso visible** esté encendido; los secretos salen como «Logro secreto», sin progreso, y al final.
- **Secretos.** Un logro secreto se ve como «Logro secreto», sin rareza y sin id, a quien no lo tiene, salvo que su dueño lo destaque: destacarlo es enseñarlo a todo el mundo. Sin id, porque uno revelado en otro sitio diría quién más tiene el mismo secreto; lo enmascarado no se puede destacar.
- **Rareza 0.** En un logro conseguido, una rareza de 0 solo dice que su dueño no está activo: no se enseña, y en el orden de las destacadas cuenta como desconocida (al final). Al navegador llega en porcentajes enteros (`ShowcasePresenter::shownRarity()`), con 0 para lo que no llega al 1 % («< 1 %»); el valor exacto solo se usa en el servidor, para ordenar las destacadas.
- **La foto nocturna.** Lo que ven los demás cambia una vez al día: el dueño ve sus logros al momento, y cualquier otra persona solo las concesiones anteriores a la última foto nocturna (`AchievementRarityInterface::current()->takenAt`). Si dos personas juegan juntas, sus listas, sus contadores y sus destacadas no suben a la vez delante de nadie. Una concesión de hoy les sale a los demás mañana. Lo que solo quita cosas se aplica al momento: una retirada (borra la fila), ocultar los logros, un perfil oculto o un logro que pasa a secreto. Sin foto todavía (módulo recién habilitado), los demás no ven nada hasta la primera noche, nunca el estado del momento. Las insignias destacadas junto al nombre (`ProfileBadgeSourceInterface`, que nunca sabe quién mira) salen de la foto para todo el mundo, también para el dueño; en su sección **Logros**, en cambio, el dueño ve la marca «Destacado» según lo que tiene elegido ahora.
- **Solo totales.** Nada nombra la mesa, la sesión o el evento que concedió un logro; las props nunca llevan la regla. Los puntos de cada logro solo viajan mientras **Puntos** está encendido, y los de un secreto enmascarado nunca uno a uno.
- **Temporadas.** Un logro por temporada se ve una vez, con las temporadas en que se consiguió («Conseguido en 2025 y 2026»: solo años) y la fecha de la última (para los demás, solo su mes). Mientras no tenga la de este año, el dueño lo ve también entre lo que le falta, con el progreso de esta temporada («Temporada 2027», «3 de 10»). Una racha enseña la serie que lleva ahora («2 de 6 meses seguidos»): la que llega a este mes o, si este mes aún no tiene nada, al anterior; un mes perdido la deja en 0.
- **Fecha por meses para los demás.** Los logros que concede una misma evaluación comparten el segundo, así que dos perfiles con «Primera partida» a las 20:31:07 dirían que esas personas jugaron juntas. Por eso solo el dueño recibe el instante (`grantedAt`); cualquier otra persona recibe el mes de la zona de visualización (`grantedMonth`, `AAAA-MM`, «noviembre de 2026»), recortado en el servidor, y la lista le llega ordenada por mes y después por nombre, nunca por el instante. Las tablas del panel (titulares de un logro, logros de una cuenta) enseñan la fecha completa solo a quien tiene `achievements.grant` o `achievements.manage`. Las insignias destacadas, la tarjeta y `/logros` no llevan fecha.
- **Contador `achievements.count`** («Logros», orden 50): cuántos logros tiene, secretos incluidos; nada con cero. Para el dueño, al momento; para los demás, según la foto nocturna.
- **Contador `achievements.level`** («Nivel», orden 55, #10): el número del nivel al que llega el total que quien mira puede ver (el dueño, el suyo de ahora; los demás, con las concesiones anteriores al corte); nada con los niveles o los puntos apagados, sin puntos, sin corte o con los logros ocultos. Enlaza la clasificación a quien tiene sesión, o `/logros`.
- **Puntos en la sección** (#10, con **Puntos** encendido): `points` con el total (del dueño, al momento; para los demás, con las concesiones anteriores al corte, y nada sin corte o sin puntos; un fallo al leerlos quita solo los puntos), el de la temporada en curso (con **Temporadas y rachas**), el nivel y, solo para el dueño, el siguiente. Cada logro visible lleva sus puntos. Los secretos que quien mira tiene enmascarados solo se cuentan (`secretCount`) y no suman a su total: si sumaran, el total menos lo visible daría sus puntos, y con ellos quién tiene un secreto que otra persona ha destacado. Con los puntos apagados, ninguna prop dice «points».
- **Ocultar mis logros.** El dueño los oculta desde la propia sección (`achievements_preferences.hidden`): nadie más ve la sección, el contador ni las insignias destacadas.
- **Insignias destacadas** (`FeaturedAchievementBadges`, fuente de insignias del perfil del core): hasta tres, las que el dueño marca con la estrella en su sección (`achievements_preferences.featured`, en su orden), o, si no elige, sus tres logros no secretos más raros; entre iguales (y solo así con la rareza apagada) el mes más reciente primero y después por nombre, nunca por el instante, para no delatar el orden de las concesiones dentro de un mes. Solo logros que tiene: uno retirado o borrado se salta. El core las enseña bajo el nombre del perfil, en su tarjeta y junto al autor en el foro, y solo si quien mira puede ver ese perfil. Una lectura por página para todas las cuentas.
- **Correo sin verificar.** Un dueño que debe verificar su correo (`EmailVerificationPolicyInterface::mustVerify()`) ve sus logros sin los controles, como el editor del perfil del core.
- **La ruta del dueño.** `PUT /logros/miembros/{handle}` (`achievements.profile.update`, `auth`, límite `achievements-profile-choices`: 20 por minuto y 200 por hora por cuenta) con `hidden` y `featured`. Solo pasa el dueño del perfil en esa dirección, con la regla del editor del perfil del core (`OwnsProfile`, `ProfileEditorInterface::ownerId()`), antes de validar nada; cualquier otra persona, administración incluida, recibe el 404 de una dirección desconocida. Una impersonación de solo lectura no guarda nada. Si el guardado falla por cualquier motivo (validación, 403, 429, 404, red), la estrella o el interruptor vuelven a lo guardado y la sección dice por qué.
- **Anonimizar** una cuenta borra sus elecciones (en cola).

### Búsqueda de la web (#71)

`/buscar` encuentra los logros del catálogo (fuente `achievements.achievements`, grupo «Logros»). Es exactamente lo que `/logros` muestra a una persona sin sesión: activos y que se pueden conseguir ahora. Los secretos nunca entran en el índice, ni con su nombre real ni con el texto enmascarado. El resultado abre el catálogo en la tarjeta del logro (`/logros#logro-<id>`). La comprobación al leer (`ChecksSearchHits`) vuelve a aplicar la regla con cada página de resultados, así que nada se ve si el módulo se desactiva o un interruptor de los ajustes lo retira. El índice se actualiza al guardar o borrar un logro y al guardar los ajustes del módulo. Requiere el core 3.105 o posterior (`module.json`), que incluye `ChecksSearchHits`.

### Puntos, niveles y clasificación (#10)

- **Puntos.** Cada concesión da los puntos que su logro tiene ahora, también de logros desactivados. `AchievementPointsRepositoryInterface` suma con una consulta agregada sobre `achievements_grants` y el catálogo, por cuenta y logro (`PointsBreakdown`: id del logro → puntos). El dueño ve su total entero y al momento. Cualquier otra persona lo ve con las concesiones que siguen en pie y se hicieron **antes del corte**, y sin los logros que son secretos ahora y tiene enmascarados (los que no tiene y el dueño no ha destacado). Una temporada es la `Season` de #8, el año natural en la zona de visualización: cuentan las concesiones guardadas para esa temporada (`season_key` = «2027», un logro repetible, aunque se concediera más tarde) y las que no tienen temporada concedidas durante ese año. `AchievementPointsInterface` (`scoped`) da el resumen de cada cuenta para quien mira, o null para los demás mientras no haya corte.
- **El corte de cada noche.** Si dos personas juegan juntas y sus totales suben a la vez, quien mire la clasificación sabría que coincidieron. Por eso los números que ven los demás (puntos y nivel de la sección, contador de nivel del perfil, de la tarjeta y del foro, la clasificación y su lista de temporadas) se calculan al leer, solo con las concesiones hechas antes del corte (`PointsCutoffInterface::takenAt()`): lo nuevo espera a la noche. Lo que quita o enmascara se aplica al momento, porque se lee en vivo: una retirada, un logro que pasa a secreto o se borra (solo suman los logros que existen y no son secretos ahora, más los revelados), un perfil o unos logros que se ocultan; y un cambio de puntos del catálogo cambia a la vez los totales de todos. Sin corte, los demás no ven nada, nunca un 0. El corte es el instante de la foto nocturna (`NightlyPhotoPointsCutoff`, sobre `AchievementRarityInterface::current()->takenAt`), el mismo que siguen la lista, el contador y las destacadas: para los demás, total y lista salen del mismo corte, y restar uno de otro no dice nada.
- **Niveles.** `LevelScale`: entre 2 y 20 niveles con nombre (40 caracteres, una línea de texto) y los puntos desde los que empiezan; el primero en 0 y cada uno por encima del anterior. Se guardan en los ajustes (`levels_scale`) solo si se cambian; sin cambiar, o mal guardados, son los seis de partida (`lang/es/messages.php` → `levels.starter`), que siguen el idioma del sitio. El nivel que ven los demás sale del total que pueden ver.
- **Clasificación.** `GET /logros/clasificacion` (`achievements.leaderboard`, `auth`, así que aplica la verificación de email del core, y límite `achievements-leaderboard`, 30 por minuto, con `ThrottleWhereListed`). Responde 404 con los puntos o la clasificación apagados, y para una temporada que no se ofrece (`?temporada=<año>`, entre la más antigua de la primera concesión (índice `achievements_grants_granted_at_index`) y la primera `season_key`, contando solo lo anterior al corte, y la temporada en curso, solo con **Temporadas y rachas**). `AchievementLeaderboardInterface` (`Infrastructure\Leaderboard\Leaderboard`):
  1. Suma con una consulta agregada las concesiones de cada cuenta anteriores al corte (`AchievementPointsRepositoryInterface::everyone()`) y pone la fila de quien mira con sus puntos de ahora. Sin corte, nadie (`available: false`). No hay caché: solo se leen ids y puntos, y todo lo demás se decide en cada petición. Las dependencias se resuelven en cada llamada, no en el constructor, porque la ruta conserva su controlador (también en `/logros`).
  2. El core dice qué perfiles de los candidatos puede ver quien mira (`VisibleProfilesOrFailInterface::amongOrFail()`, en trozos de `MAX_IDS`, con la misma regla que la página del perfil) y da su dirección, nombre público y avatar. Nunca un filtro propio ni piezas internas del core. Si no se pueden leer (o falla un solo trozo), la clasificación entera queda «no disponible», sin decir nada de quien mira: nunca vacía, ni con puestos calculados sobre una parte, ni «no tienes nombre público».
  3. Fuera quien no tiene nombre público, también para sí: nadie sale con el nombre de la cuenta. Las elecciones se leen de nuevo en cada petición, así que ocultar los logros o salir de la clasificación se nota al momento.
  4. El total de cada fila es el que quien mira puede ver (el suyo, entero y de ahora; el de los demás, con lo anterior al corte y sin los logros secretos ahora que tiene enmascarados); fuera las filas que se quedan sin puntos. Los puestos se cuentan entre lo que queda, con empates («1, 2, 2, 4»), y los empates se ordenan por nombre público e id, nunca por la fecha de una concesión: un hueco nunca delata a alguien que quien mira no puede ver. 25 por página; la fila de quien mira se envía aparte si está en otra página, y si no sale se le dice por qué (solo de sí): sin puntos, logros ocultos, fuera por elección, sin nombre público o, si su cuenta aún no tiene fila de perfil, sin perfil público (`no_profile`). Si algo no se puede leer, no se dice nada de quien mira.
  Si algo falla, también al leer las temporadas, la página no enseña a nadie (`available: false`), no dice nada de quien mira y se avisa una vez al día; nunca un 500.
- **Salir de la clasificación.** `achievements_preferences.in_leaderboard` (#6; por defecto, se aparece). Se cambia en la pestaña «Logros» de la cuenta y también desde la sección del perfil, en la misma ruta de las elecciones del dueño (`leaderboard`, opcional); la pestaña lo acepta siempre, también antes de que haya clasificación, y la sección lo enseña solo con `leaderboardShown()`. Se nota al momento: las elecciones se leen en cada petición.

### Rareza

La parte de la gente activa que tiene cada logro. Gente activa: cuentas con al menos un hecho en el registro desde el mismo día de la zona de visualización de hace doce meses, ni desactivadas ni anonimizadas, y solo cuentas que siguen existiendo (los hechos de una cuenta borrada del todo, que no tienen clave foránea, no cuentan). El índice `achievements_facts (occurred_at, user_id)` sirve esa consulta.

Se calcula **solo de noche**: `RefreshAchievementRarityJob` (`achievements:rarity`, a las 03:30 de la zona de visualización) toma la foto con dos consultas agregadas y la guarda en la tabla `achievements_snapshots` (clave `daily`: el instante de la foto y la rareza de cada logro con dos decimales). Nunca se recalcula al conceder ni al retirar: si subiera al momento, quien mirara `/logros` cada poco vería subir un logro a la vez que el contador de dos personas y sabría que jugaron juntas. `AchievementRarityInterface` (`scoped`) solo lee la foto, nunca calcula: sin foto no hay rareza. Se avisa en el registro, una vez al día por motivo (`achievements:warned:`), cuando la fila no se puede leer (`snapshot_unreadable`), cuando su contenido no se entiende (`snapshot_malformed`) y cuando la última foto tiene más de 26 horas (`snapshot_stale`: el programador no está corriendo). Sin ninguna foto todavía, tras habilitar el módulo, no se avisa: es lo esperado hasta la primera noche. Al navegador llega en porcentajes enteros («< 1 %» por debajo del 1 %, y «100 %» solo si lo tiene exactamente toda la gente activa: 99,6 sale como 99). Con **Rareza** apagada no se enseña en ningún sitio, pero la foto se sigue tomando, porque decide también lo que ven los demás. La tabla admite otras claves, por si otra mecánica necesita su propia foto nocturna.

### Página `/logros`

`achievements.index`, para todo el mundo: los logros que se pueden conseguir ahora (estado *Activo* o *Solo a mano*, con `AchievementStatusRule`), con la rareza de cada uno y los secretos ocultos, más los que la persona ya tiene, aunque ya no se puedan conseguir. Los que se repiten llevan «Cada temporada», y la página dice qué temporada es. A quien ha iniciado sesión, y solo a esa persona, cada uno de ellos le dice si lo tiene esta temporada, en qué temporadas anteriores lo consiguió y cuánto lleva en la actual (`AchievementShowcaseInterface::seasonStandings()`); nunca se construye la posición de otra persona. Con **Puntos** encendido, cada logro lleva sus puntos (un secreto enmascarado, no); con la clasificación encendida, quien tiene sesión ve el enlace a ella. Las funciones siguen a los módulos instalados: un logro sin fuente no se ofrece. Al habilitar el módulo por primera vez, `AchievementsMenuLinkSeeder` añade «Logros» al final del menú de la cabecera, como enlace del módulo: se mueve o se borra en *Sitio web → Navegación* y no vuelve.

## Avisos y anuncios

Dos categorías de avisos, solo en la campana (nunca por correo, así que no hay resumen diario), opcionales y encendidas por defecto; cada persona las apaga en *Ajustes de la cuenta → Avisos* (`AchievementNoticeCategories`, icono `trophy`):

- **`achievements.earned`** («Has conseguido…»): al dueño, de lo que acaba de conseguir. Sus propios logros, así que los secretos van con su nombre.
- **`achievements.announcements`** («Ana, Bob y 3 más consiguieron logros raros en noviembre»): un resumen mensual de los logros raros y de retos de otras personas.

**Cuándo.** `QueueAchievementNotice` escucha `AchievementGranted` (en cola, tras el commit). Una concesión silenciosa no avisa nunca: un recálculo, lo que ya se cumplía antes (`AnnouncementWindow`) o un lote marcado «en silencio». Las demás se apuntan dos veces en `achievements_pending_notices` (tipo `earned` y `announcement`; la fila se va con la concesión si se retira o se anonimiza la cuenta).

**Al dueño.** Cada concesión encola `DeliverAchievementNoticesJob` un minuto después (`DELAY_SECONDS`), único por persona mientras espera. Ese job manda un solo aviso con todas las concesiones pendientes de la persona: una evaluación que concede cientos da un aviso («Has conseguido 120 logros», con tres nombres y «y 117 más»). Lo pendiente se bloquea mientras se manda y se borra solo después, en la misma transacción. El aviso se monta antes de `notify()` (`AchievementsEarnedNotification::for()`), porque el canal de la campana del core se traga lo que falla mientras lo monta: si algo falla, falla el job y todo sigue esperando al reintento, y repetirlo no avisa dos veces.

**A los demás: resumen mensual.** A quien no es el dueño, de un logro solo se le dice el mes: las concesiones de una misma evaluación comparten segundo, y salir a la vez, o el mismo día, diría quién jugó con quién. `ReleaseAchievementAnnouncementsJob` sale el día 1 de cada mes a las 10:00 de la zona de visualización (`achievements:announcements`) con todo lo conseguido antes de ese mes, y manda **un aviso por lector y mes** (clave `achievements.announcements:<AAAA-MM>`). Cada concesión va bajo el mes de la zona de visualización en que se consiguió: lo que llega tarde (una concesión del 31 a las 23:59 encolada después del resumen, un mes cuyo resumen falló) sale en el siguiente, con su propio mes, y el título nunca nombra un mes falso. El título va en singular con un solo logro, y dice «raros», «de retos» o los dos según lo que lleve. El título nombra a dos personas y cuenta el resto; el cuerpo da, por persona y en orden alfabético, el nombre de sus logros, nunca el día, la hora, ni con quién. Se decide al salir y falla cerrado (`AnnouncementRule`):

- el interruptor **Anuncios de logros raros** encendido, con los ajustes leídos con `readStrictly()`. Si no se pueden leer, no se toca nada, el job se reintenta (10 minutos, 1 hora y 6 horas) y en el último intento falla con `AchievementSettingsUnreadableException`, para que se vea; si el interruptor está apagado, lo que esperaba se descarta y no se anuncia después;
- el dueño lo ha pedido (`achievements_preferences.announce_rare`, apagado por defecto) y no oculta sus logros, en el momento del resumen;
- cada concesión es de un reto (`GrantSource::Challenge`) o de un logro que tiene **menos** gente activa que el umbral (`AchievementRarityInterface::current()`; con la rareza desconocida no se anuncia), venga de una regla o de una concesión a mano;
- nunca un lote: dice quién participó en una cosa, y eso los demás solo lo ven como totales.

Se reparte en tandas de 100 cuentas (`DeliverAchievementAnnouncementsJob`, con `notify()` por el canal `site` del core), encoladas tras el commit; lo pendiente se borra en la misma transacción. Cada tanda prefiere no repetir a completar: antes de mandar nada lee los ajustes en modo estricto (si no se pueden leer, se reintenta y en el último intento falla) y todo lo que comparte (cada dueño y lo que tienen los lectores), así que lo que falla ahí se reintenta sin que nadie lo haya recibido. Una vez empieza a mandar, una cuenta que falla se registra y se salta, y nunca se manda otra vez a las demás. Al entregar se vuelve a mirar todo lo anterior por dueño y, para cada lector, si puede ver el perfil del dueño (`PublicProfileServiceInterface::findByHandle()`, la regla de la página del perfil). Nadie recibe noticias de sí mismo. Un logro secreto solo se nombra a quien también lo tiene, o si el dueño lo ha destacado; a los demás se les cuenta («un logro secreto»). Lo que tienen los lectores se lee en una consulta por tanda, y solo si algún secreto lo necesita. Un anuncio ya entregado se queda en la campana aunque el dueño cambie de idea después.

El módulo no depende del módulo de anuncios: todo va por los contratos de avisos del core (`HasMailCategory`, `HasSiteNotification`).

## Pestaña «Logros» de la cuenta

`/perfil?tab=achievements`, en el hueco `profile-sections` con `profileTab` (`AccountAchievementsTab`, props compartidas `achievementsAccount` y `achievementsAccountVisible`, solo en `profile.show`):

- **Anunciar mis logros raros** (`announce_rare`, apagado), mientras **Anuncios de logros raros** esté encendido;
- **Aparecer en la clasificación** (`in_leaderboard`, encendido), siempre, para que cada cual pueda salirse antes de que se encienda; la usa la clasificación (#10; con puntos y clasificación encendidos, `leaderboardOn` = `leaderboardShown()`).

Mientras la persona deba verificar su correo no hay pestaña. Cada interruptor se guarda al momento con `PUT /logros/preferencias` (`achievements.account.update`, `auth`, mismo límite que la sección del perfil: 20 por minuto y 200 por hora). Cada escritor de `achievements_preferences` escribe solo sus columnas, en una sola sentencia (`saveShowcase()` para ocultar y destacados, `saveChoices()` para la pestaña), así que ninguno devuelve a un valor viejo lo que cambió el otro. Pedir que se anuncie mientras los anuncios están apagados se rechaza con un error de validación, nunca con un guardado que no guarda. Una impersonación de solo lectura no guarda nada.

## Analítica de uso

El módulo declara sus eventos con `registerUsageEvents()` y los lanza desde el servidor con `UsagePublisherInterface::record()` (contrato en `docs/modules/usage-events.md` del core). Se lanzan al guardar, solo cuando algo cambió de verdad, y nada sale si la analítica está apagada, si se está impersonando o si la persona pide no ser rastreada. Las propiedades son solo valores cerrados, tramos o sí/no: nunca un logro, un nombre ni quién tiene qué. **Las concesiones no se registran nunca.**

| Evento | Propiedades | Cuándo |
|---|---|---|
| `achievements.visibility.changed` | `hidden` (sí/no) | `PUT /logros/miembros/{handle}` cambia «ocultar mis logros» |
| `achievements.leaderboard.changed` | `shown` (sí/no) | Cambia «aparecer en la clasificación», desde la pestaña de la cuenta (`PUT /logros/preferencias`) o desde la sección del perfil |
| `achievements.featured.changed` | `featured_bucket` (tramo: 0, 1, 2-5) | Cambia el conjunto de logros destacados (otro orden no cuenta); solo cuántos, nunca cuáles |
| `achievements.recognition.given` | ninguna | Un reconocimiento dado (`RecognitionsController::store`); un duplicado o uno rechazado no cuenta. Los tipos son datos de la administración y no salen |

Guardar sin cambios no lanza nada. `/perfil*` no se mide nunca, así que los eventos que salen de la pestaña de la cuenta llevan la dirección fija del módulo (`/_server/achievements`); es lo esperado.

Filtro `season` en `Achievements/Leaderboard` (`registerUsageFilters()`): los años de temporada que ofrece la página (los mismos que ve cualquiera, sin cuenta; vacío mientras las temporadas estén apagadas). «Todo el tiempo» se manda como `none`. La página llama a `trackFilter('season', …)` desde el selector y desde los enlaces de «todo el tiempo» y de la temporada actual, nunca desde un observador.

No hay eventos de «logro visto» ni de «logro compartido»: no existe página de un logro suelto ni función de compartir, y la visita al catálogo ya la cuenta el core.

## Retos de la asociación

Objetivos entre todas las personas («entre todos, 40 partidas en diciembre») con un logro de recompensa para quien contribuya. Solo con el interruptor **Retos** encendido; apagado, desaparecen del panel y de la web, no se cuentan y las recompensas concedidas se quedan.

### Panel

*Personas → Logros → Retos* (entrada hija de «Logros», `ChallengeResource`, slug `retos`), con la política `ChallengePolicy`: `achievements.view_any` o `manage` para ver la tabla, `achievements.manage` para crear, editar, cerrar y borrar. Un reto cerrado no se edita ni se vuelve a abrir; solo se borra uno que nunca se consiguió (diálogo y casilla obligatoria en los dos casos). La tabla cabe en todos los anchos: acciones en el menú **⋯** con «Ver detalles» primero y columnas secundarias con `visibleFrom()`. En una impersonación de solo lectura se rechaza todo, como en el resto del panel.

Cada reto tiene nombre (80 caracteres), descripción (300), primer y último día (días de calendario de la zona de visualización, los dos incluidos), quién participa (todas las personas o solo socios), la recompensa y una regla. Tabla `achievements_challenges`.

- **Recompensa.** Un logro activo, no secreto, que solo se concede a mano y no se repite cada temporada (`ChallengeRewardRule`), comprobado al elegirlo, al enseñar el reto, al conceder y al guardar un reto cuyas fechas o lo que cuenta cambian (un reto pasado puede volver a contarse). Mientras un reto lo use, el logro no se puede borrar (`AchievementPolicy::delete()`). Mientras el reto se siga contando, el formulario de logros tampoco deja desactivarlo, hacerlo secreto ni darle una regla. En un reto para socios, ver la recompensa en un perfil ya insinúa que esa persona es socia; la guía lo avisa.
- **Reto conseguido.** Lo que cuenta, sus fechas, quién participa y la recompensa quedan fijos (`ChallengePolicy::changeWhatCounts()`, campos desactivados, y el servidor descarta lo que llegue de ellos); solo cambian nombre y descripción. Si ya ha empezado, el formulario avisa de que cambiar lo que se cuenta cambia el progreso.
- **Borrar.** Se decide otra vez bajo el bloqueo de la fila (`deleteUnlessCompleted()`): un reto que se completó mientras el diálogo estaba abierto no se borra.
- **Cambiar quién participa.** Al cambiar el público de un reto (a socios o desde socios), el modelo pone a cero su recuento y la foto de la noche (`progress_at` y `shown_at` nulos) y borra las aportaciones y lo guardado sobre quién es socio: nada del público anterior se enseña. El recuento encolado empieza de nuevo, y un reto que pasa a ser para socios dice «Aún no se ha contado» hasta la noche siguiente. `count_version` sube en SQL (`count_version + 1`), así que dos guardados a la vez nunca escriben la misma versión.
- **Duración mínima.** Un reto dura al menos 28 días contando el primero y el último (`Challenge::MIN_DAYS`, `Challenge::lengthInDays()`): el total de un reto de una tarde o un fin de semana diría quién estuvo en esa mesa o en ese evento. Lo comprueba el formulario y otra vez el servidor al crear y al guardar (`ChallengeForm::assertLongEnough()`), también en un reto más corto guardado antes de la regla, que no se vuelve a guardar hasta que dure lo suficiente. Un reto conseguido conserva sus fechas y sigue cambiando nombre y descripción.

### Regla

JSON con versión, como la de los logros (`ChallengeRule`):

```json
{"version":1,"metric":"subjects","kind":"game_session","filters":{"role":"player","attribute":{"key":"game_system","value":"<id>","label":"…"},"placement_max":3},"target":40}
```

`metric` es `subjects` (cada partida o evento una vez), `participations` (cada persona en cada uno) o `people` (personas distintas). La actividad y los filtros los lee `AchievementRule`, así que significan lo mismo que en un logro. Una regla que no se entiende entera es ilegible: el reto no se cuenta ni concede nada.

### Cómo se cuenta

`ChallengeEvaluatorInterface` (`ChallengeEvaluator`) lee del registro de actividad los hechos de la actividad entre las 0:00 del primer día y las 23:59 del último en la zona de visualización (`TimezoneServiceInterface::displayDayRange()`), sin los de cuentas anonimizadas, aplica los filtros (`ChallengeCalculator`, puro) y guarda el total, cuántas personas contribuyeron y la aportación de cada una (`achievements_challenge_contributors`).

- **Solo socios.** Pregunta al core quién es socio (`AssociationMembersAmongInterface`), nunca compara nombres de rol; si no se puede leer, el reto se deja como estaba y se reintenta. Lo que responde se guarda (`achievements_challenge_audience`): dentro de las fechas se vuelve a preguntar en cada recuento; pasado el último día queda congelado, y solo se pregunta una vez por quien aparece entonces con un hecho tardío.
- **Cambios concurrentes.** `count_version` sube cuando cambia lo que se cuenta, las fechas, quién participa o la recompensa (no el nombre). `saveProgress()` comprueba bajo el bloqueo que es la versión que se cargó; si no, descarta el recuento y no concede nada, y el cambio ya encoló el recuento de la versión nueva.
- **Cerrar.** Se cierra bajo el bloqueo de la fila, y las recompensas se conceden con ese mismo bloqueo mientras el reto siga abierto (`whileOpen()`, que toma antes las cuentas): después de cerrar, nadie más la recibe, aunque se cierre entre el recuento y las concesiones.
- **Cuentas anonimizadas.** Las aportaciones, lo guardado sobre quién es socio y la lista mensual solo se escriben para cuentas leídas sin anonimizar con un bloqueo compartido dentro de la misma transacción (`LiveAccounts`), que se toma antes que la fila del reto, como hace el borrado: una anonimización que empieza a la vez espera y después borra lo escrito.
- **SQL o PHP.** Los filtros por atributo viven en JSON y los socios se preguntan al core, así que la suma se hace en PHP sobre los hechos del periodo (una consulta por el índice de `occurred_at`).

Se cuenta en `EvaluateChallengesJob` (único mientras espera en la cola):

- tras cada cambio del registro (`AchievementFactsChanged`), en silencio si viene de un recálculo;
- al crear un reto o cambiar su regla, sus fechas, quién participa o la recompensa;
- al encender **Retos** o volver a encender un tipo de actividad;
- cada noche (`achievements:challenges`, a las 04:10 de la zona de visualización), porque quién es socio cambia sin que cambie ningún hecho. Esta cuenta (`publish`) además publica lo que los demás ven de los retos para socios (`publishShown()`, columnas `shown_*`).

Un reto se cuenta desde su primer día hasta 30 días después del último (`Challenge::LATE_FACTS_DAYS`), porque hay actividad que se registra tarde. No se cuenta si está cerrado, si su tipo de actividad está apagado o no tiene fuente (se queda el último total), si su regla es ilegible o si los ajustes no se pueden leer.

### Recompensa

En cuanto el total llega al objetivo, el reto queda *Conseguido* para siempre (`completed_at`, el instante del hecho que lo alcanzó), aunque el total baje después. Cada persona que contribuyó recibe la recompensa con origen `challenge` a través de `AchievementGranterInterface`, y también quien contribuya después mientras se siga contando. No se concede a quien ya la tiene ni a quien se la retiraron a mano, ni mientras la recompensa no cumpla `ChallengeRewardRule`.

Solo conceden los recuentos con aviso, y cada concesión se anuncia (`AchievementGranted` con `silent` falso): el momento que cuenta es cuando se descubre. Un recuento silencioso (un recálculo) guarda el total y la completación, y el siguiente recuento con aviso concede, como mucho a la noche siguiente. Un reto para socios concede con origen `member_challenge` (`GrantSource::MemberChallenge`): su recompensa dice que quien la tiene es socio, así que el resumen mensual solo la cuenta si su perfil ya lo enseña (`ProfileMembershipDisplayInterface`). Si no se puede leer, esas concesiones no se consumen: siguen esperando para el resumen siguiente (bajo su propio mes) y se avisa en el log, una vez al día. El resto del resumen sale igual. Las concesiones van por el mismo camino que cualquier otra (`QueueAchievementNotice`): el dueño lo sabe enseguida en la campana y los demás en el resumen mensual de anuncios, bajo el mes de la concesión, que es cuando se descubrió que el reto se completó (o la persona contribuyó), nunca uno anterior aunque los hechos sean de otro mes.

### En la web

- **Retos cerrados.** Solo se enseñan si se consiguieron; en uno para socios, según la foto de la noche (`shown_completed_at`), así que «Cerrado» nunca delata «conseguido desde anoche».
- **Retos para socios: el total de la noche.** Lo que se enseña de un reto para socios (total, personas que contribuyeron y si se consiguió) es la foto de la última cuenta nocturna (`Challenge::asOthersSeeIt()`), no el recuento del momento: un total que sube una hora después de acabar una mesa diría quién estaba en ella y que es socio. Vale para `/logros` y para el bloque. Conceder sigue siendo inmediato, y cada persona ve su propia aportación al momento. Hasta la primera noche el reto dice «Aún no se ha contado». Los retos para todas las personas se enseñan tal como se cuentan. En el panel, como la columna de titulares del catálogo, el progreso, el estado y las personas son los del momento solo para quien puede conceder o gestionar logros (`AchievementPolicy::seesGrants()`, `ChallengeResource::seen()`); quien solo puede verlos recibe la foto de la noche.
- **`/logros`**: antes del catálogo, los retos en marcha, los que empiezan en los próximos 30 días y los que terminaron hace menos de 30 (`ChallengeBoardInterface`), con barra de progreso, fechas (con el año si no son del año en curso), recompensa y cuántas personas contribuyeron. Un reto nunca contado dice «Aún no se ha contado» en vez de un 0, y no sale uno sin fuente, con su tipo apagado o con una recompensa que ya no lo es.
  - Con la sesión iniciada, cuántas veces participó esa persona; en un reto para socios, solo si lo es.
  - De un reto conseguido, hasta doce de las personas que tienen la recompensa según la lista del mes, con la tarjeta del perfil del core (`ProfileCardServiceInterface::card()`, como mucho 16 tarjetas, guardado 5 minutos por visor): solo perfiles que quien mira puede ver, solo con su nombre público y nunca quien oculta sus logros. En un reto para socios, solo tarjetas que ya enseñan la insignia de socio (`showsMembership`), más la del propio visor.
  - **Lista mensual.** Quién puede salir en la lista se decide el día 1 de cada mes a la misma hora que el resumen de anuncios (`ListChallengeCompletersJob`, `achievements:challenge-lists`, `RELEASE_DAY` a las `RELEASE_AT` de la zona de visualización): quien contribuyó y tenía la recompensa entonces, conseguida estrictamente antes de la última foto nocturna de rareza, como se ven los perfiles ajenos (una del mismo segundo de la foto espera a la siguiente; `ChallengeHolders::among(…, $grantedBy)` con `AchievementGrantRepositoryInterface::holdersBefore()`, filtrado en SQL; sin foto, la lista se queda como estaba) (`achievements_challenge_listed`). Al encender **Retos** se hace una vez (`catchUp`, 15 minutos después, tras el recuento), y si la del día 1 falla del todo se repite una vez 24 horas después. Hasta el mes siguiente no se añade nadie, aunque ya tenga la recompensa, así que un nombre nuevo nunca dice cuándo la consiguió. Al dibujarla aún se quita a quien ya no tiene la recompensa, oculta sus logros o su perfil. Lo guardado 5 minutos por visor sale de esa lista mensual.
  - Nunca se dice cuántas personas tienen la recompensa junto a cuántas contribuyeron: juntos delatarían una retirada. Ninguna fecha por persona.
- **Bloque `achievements.challenge`** («Reto de la asociación»), para el pie de página, las ventanas emergentes y la página de enlaces: el reto elegido en sus ajustes o, sin elegir, el reto en marcha que antes termina (si no hay, el siguiente en empezar). Sin reto que enseñar no se dibuja. Solo da totales; la lista de personas solo está en `/logros`.

Nada de esto nombra una mesa, una sesión o un evento, pero un total que cambia justo después de una partida diría quién estuvo en ella. Por eso un reto dura al menos 28 días, los retos para socios se enseñan con el total de la noche y la lista de quién lo consiguió solo crece una vez al mes.

Al anonimizar una cuenta se borran sus aportaciones, lo guardado sobre si era socia y su sitio en la lista mensual, y deja de figurar como quien creó o cerró un reto; el total se recalcula en la siguiente cuenta.

## Reconocimientos (#11)

Quienes juegan juntos se reconocen lo bueno («Gran narración», «Buen compañero», «Ayuda a quien empieza», «Gran ambiente»; tipos en *Personas → Logros → Tipos de reconocimiento*, `achievements_recognition_types`, iniciales con `StarterRecognitionTypesSeeder`). Un tipo dado no se borra: se apaga. Cada tipo tiene «Para quién» (#45, columna `audience`, `RecognitionAudience`): `directors` (la dirección), `players` (jugadores) o `both` (ambos, por defecto). Un valor guardado que esta versión no conoce no se da a nadie. Los tipos iniciales llevan su rol solo cuando se crean en una instalación nueva («Gran narración» para la dirección, «Buen compañero» para jugadores, los otros dos para ambos); en los sitios que ya los tenían quedan en «Ambos», sin migración de datos, y cada sitio los ajusta desde el panel. Quién jugó con quién no es público, y eso decide todo lo demás (`RecognitionsInterface`):

- **Quién se ofrece**: en `/logros/reconocimientos`, las sesiones de mesa y campañas (`game_session`, `campaign`; nunca torneos) de la persona dentro del plazo (`recognitions_window_days`, 14 por defecto, hasta el final del último día en la zona de visualización). Los participantes salen del lector del core (`ActivityReaderInterface::facts()`, solo con `Read`), solo con los roles `player` y `director` (`RecognitionWindow::ROLES`, #43: quien solo creó la mesa, `creator`, no participa), y el título, de `describe()` para quien da. Solo se ofrecen perfiles que quien da puede ver (`VisibleProfilesOrFailInterface::amongOrFail()`), con nombre público, sin desactivar y sin los logros ocultos. Si el core no puede decirlo, no se ofrece a nadie: `openSubjects()` lanza `RecognisablePeopleUnavailableException` (nunca una lista vacía, que diría «nadie a quien reconocer»), la página recibe `subjectsAvailable: false` y dice que ahora no lo puede mostrar, `give()` responde `Refused` y la invitación diaria ni se envía ni se marca, así que sale otro día. En los reconocimientos propios la otra persona conserva su nombre pero pierde el enlace al perfil, con un aviso propio (`recognitions_profile_links_unavailable`). Cada persona lleva los tipos activos de su rol en esa cosa (`typeIds`: los de dirección si la dirigió, los de jugadores si la jugó, los de ambos siempre); quien no tiene ninguno no se ofrece. `give()` lo vuelve a comprobar con lo que dice la fuente en ese momento, bajo el bloqueo de la cosa, y responde `Refused` si el tipo no vale para el rol de quien lo recibe. La persona viaja por su dirección, nunca por su id, y cualquier rechazo responde lo mismo.
- **Uno por quien da, cosa y quien recibe**, nunca a sí misma (`achievements_recognitions`, clave única).
- **Quien recibe** ve quién se lo dio, el tipo y el mes y año, nunca la cosa, y puede quitarlo (`DELETE /logros/reconocimientos/{id}`). **Quien da** ve lo suyo. **Los demás**, en la sección `achievements.recognitions` del perfil y en el contador del mismo nombre, solo totales por tipo, contados hasta el día 1 del mes en curso (`RecognitionCut`). El dueño, al momento. Con los logros ocultos, nada.
- **Avisos** (categoría opcional `achievements.recognitions`, solo campana): «Ana te ha reconocido: «Gran narración»» a quien lo recibe, y una invitación al día como mucho (`achievements:recognition-prompts`, 10:00) a quien participó, una vez por cosa. Nada a los demás.
- **Se borran** cuando el registro deja de tener a cualquiera de los dos en esa cosa como `player` o `director` (`ActivityLedger`, bajo el bloqueo de la cosa), al anonimizar a cualquiera de los dos (`achievements.recognitions`) y desde la ficha de la persona en el panel (tabla `AccountRecognitions`, nombres enmascarados, sin la cosa, con mes y año, diálogo y casilla). No hay lista general. Ver la tabla pide `achievements.moderate_recognitions` y `UserPolicy::view()` sobre la cuenta; borrar una fila pide además `RoleGrantPolicy::canManageAccount()` sobre las dos personas de esa fila (sin eso la acción no sale, y se comprueba otra vez al ejecutarla). Por eso el rol que modera tiene que cubrir los permisos del rol de socio, o no podrá borrar en las cuentas de los socios. Quien recibe uno siempre puede quitarlo desde la web.
- Límite `achievements-recognitions`: 20 por minuto y 100 por hora por cuenta, al dar y al quitar.
- Los ids son aleatorios (UUID v4), nunca ordenados por tiempo: el id llega a las dos personas y al panel, y uno v7 diría el instante exacto.
- Dar se hace bajo el bloqueo de la cosa en el registro (`withSubjectLock()`), igual que su actualización: una que quita a alguien espera y después borra lo dado.
- Un aviso «recibido» por reconocimiento, nunca agrupado, con el reconocimiento como sujeto (`achievements.recognition`) y quien da como actor solo si el texto le nombra (el core lo borra al anonimizarle). Lo borre quien lo borre, su aviso se olvida con `MailSubjectMuteServiceInterface::forgetSubject()` después del commit (`DB::afterCommit()`), así que un fallo ahí nunca deshace el borrado.
- En la web, quitar uno se confirma en un diálogo con casilla obligatoria.

## Catálogo inicial

Al habilitar el módulo por primera vez, su seeder crea un catálogo que cada sitio puede editar y borrar: bienvenida (primera partida, perfil completo, primer mensaje en el foro), partidas jugadas (1, 10, 50 y 100), dirigidas (1 y 10), primera mesa creada que llega a jugarse, sistemas distintos (3 y 10), campaña completada, primer torneo, podio, 5 eventos, 1, 3 y 5 años de cuenta, primera propuesta aceptada y comunidad (jugar con 10 personas distintas, dirigir a 20 y mentor). Solo empiezan activos los que tienen fuente; los demás salen como *Sin fuente*.

```bash
php artisan achievements:install-starter-catalogue
```

Es idempotente: crea solo los que faltan (por su `starter_key`) y deja como están los que ya hay, editados o no. Un logro inicial que se borró vuelve desactivado (`achievements_starter_keys` recuerda los que se crearon). Encola una sola evaluación para todos los que crea activos.

## Permisos

| Permiso | Para qué |
|---|---|
| `achievements.view_any` | Ver los logros en el panel |
| `achievements.manage` | Catálogo y retos: crear, editar, cerrar y borrar (sugerido para el rol `editor`). También gestiona los tipos de reconocimiento y su «Para quién». Ve quién tiene cada logro, también tras un lote, es decir, quién participó: dalo solo a quien ya ve esas participaciones en su módulo |
| `achievements.grant` | Conceder, conceder en lote y retirar logros (sin rol por defecto). Ve a quién se concede en lote, es decir, quién participó: dalo solo a quien ya ve esas participaciones en su módulo |
| `achievements.moderate_recognitions` | Ver y borrar los reconocimientos de una persona desde su ficha (sin rol por defecto). Dice con quién jugó, sin la partida y con mes y año: dalo solo a quien modera |
| `achievements.configure` | La página de ajustes (sin rol por defecto) |

## Ajustes

*Sistema → Configuración → Logros* (hueco 128 del clúster de configuración). Cada mecánica tiene su interruptor; una mecánica apagada no se ve, sus rutas responden 404 y sus reglas no se evalúan, y lo ya concedido se conserva.

| Ajuste | Por defecto |
|---|---|
| Progreso visible, rareza, logros secretos, temporadas y rachas, logros de comunidad | Encendidos (los logros secretos, apagados si el valor guardado está mal formado) |
| Concesión en lote | Apagada (también si el valor guardado está mal formado) |
| Anuncios de logros raros | Encendido, con umbral de rareza del 10 % |
| Puntos, niveles, clasificación, retos | Apagados; los niveles y la clasificación necesitan los puntos (el formulario deja encenderlos, pero no se enseñan sin puntos) |
| Escala de niveles | Seis niveles de partida: Primeros pasos (0), Aprendiz (20), Habitual (50), Pilar del grupo (100), Referente (175), Leyenda (275) |
| Reconocimientos | Apagados, con un plazo de 14 días. Solo existe el ajuste: todavía no hay nada que lo use |
| Un interruptor por tipo de actividad | Encendidos (un tipo sin interruptor cuenta) |

El resto del módulo lee los ajustes a través de `AchievementsSettingsInterface` (`progressEnabled()`, `rarityEnabled()`, `announcementsRarityThreshold()`, `metricKindEnabled($kind)`…), nunca de la tabla.

## Instalación

1. Descarga `achievements-X.Y.Z.zip` de la última release de `DavidMRGaona/guildforge-achievements` en GitHub.
2. En el panel, activa el modo mantenimiento (**Sistema → Configuración → Configuración del sitio** → pestaña **Mantenimiento**).
3. En **Módulos**, pulsa **Instalar**, sube el ZIP y pulsa **Instalar / actualizar**.
4. Pulsa **Habilitar** en el módulo: la primera vez ejecuta sus migraciones, crea el catálogo inicial y añade «Logros» al menú de la cabecera.
5. Desactiva el modo mantenimiento.
6. Ejecuta `php artisan achievements:recalculate` una vez, para registrar la actividad anterior a la instalación. Concede en silencio lo que ya se cumplía. Mientras no se haga entero para las fuentes de partidas, el lote de la noche no decide ningún Mentor (ver «Mentor»).
7. Da los permisos (ver «Permisos»): `achievements.configure` y `achievements.grant` no tienen rol por defecto.

Hasta la primera foto nocturna (a las 03:30 de la zona de visualización), cada persona ve sus logros, pero los demás no ven nada ni hay rareza. Las mecánicas apagadas de partida (puntos, niveles, clasificación, retos, concesión en lote) se encienden en *Sistema → Configuración → Logros*.

Las versiones nuevas se aplican desde **Actualizaciones de módulos** (también con el modo mantenimiento activo) o con `php artisan module:update achievements`.

### En desarrollo

Con el repositorio clonado en `src/modules/achievements`, desde `src/`:

```bash
php artisan module:discover
php artisan module:enable achievements
```

Los componentes Vue se compilan con las herramientas del core:

```bash
docker exec guildforge_node npm run build:module -- achievements
```

En las releases los assets los compila el CI y van dentro del ZIP.

## Guías de ayuda

En `resources/knowledge/es/`, comprobadas con `php artisan knowledge:lint --module=achievements` (y en los tests, `KnowledgeGuidesTest`):

| Guía | Público | Ayuda contextual |
|---|---|---|
| `achievements.site.achievements` «Tus logros» | Web | `/logros` |
| `achievements.site.showcase` «Destacar u ocultar tus logros» | Web | |
| `achievements.site.notices` «Avisos y anuncios de logros» | Web | |
| `achievements.site.points` «Puntos, niveles y clasificación» | Web | `/logros/clasificacion` |
| `achievements.site.challenges` «Retos de la asociación» | Web | Retos de `/logros` |
| `achievements.site.privacy` «Qué ven los demás de tus logros» | Web | Pestaña «Logros» de la cuenta |
| `achievements.panel.catalogue` «Catálogo de logros y sus reglas» | Panel (`view_any`, `manage` o `grant`) | Lista y edición de logros |
| `achievements.panel.grants` «Conceder y retirar logros a mano» | Panel (`grant` o `manage`) | Ficha de un logro |
| `achievements.panel.challenges` «Retos de la asociación» | Panel (`view_any` o `manage`) | Lista y edición de retos |
| `achievements.panel.settings` «Ajustes de los logros y recálculo» | Panel (`configure`) | Página de ajustes |

Cada guía de la web dice qué ven los demás de lo que explica; la de privacidad lo reúne todo. Una mecánica nueva añade su parte a la guía que le toca y, si cambia lo que ven los demás, también a la de privacidad.

## Tests

Desde `src/` (o dentro del contenedor `guildforge_app`):

```bash
XDEBUG_MODE=off vendor/bin/phpunit -c modules/achievements/phpunit.xml
```

`php artisan test` no ejecuta los tests de los módulos.

Los componentes Vue tienen sus tests en `tests/js` (Vitest, Vue Test Utils y happy-dom) y se ejecutan con las herramientas del core, porque importan sus fuentes con `@/`:

```bash
docker exec guildforge_node sh -c 'cd modules/achievements && ../../node_modules/.bin/vitest run'
```

`tests/js/setup.ts` carga los textos del core y del módulo en castellano y sustituye Inertia (router y enlaces) y el layout del sitio.

## Calidad del código

El módulo pasa las mismas herramientas que el core, con su configuración: Rector, Pint, PHPStan, ESLint, Prettier, `vue-tsc` y Vitest. En cada pull request las ejecuta el job *Quality* de `tests.yml`. Desde la raíz del core:

```bash
make check MODULE=achievements
```

## Publicar una versión

1. Sube `version` en `module.json` (un módulo nuevo empieza en `0.0.0`, sin publicar).
2. Crea y empuja la etiqueta `vX.Y.Z` (debe coincidir con `version`).
3. El workflow `release.yml` ejecuta los tests contra el core (`main`, o la variable `GUILDFORGE_HOST_REF`), compila los assets y publica `achievements-X.Y.Z.zip` con su `.sha256` en la release.
