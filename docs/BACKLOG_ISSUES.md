# Backlog inicial y guía de trabajo (Issues, Tablero, CI y TDD)

> Guía práctica para organizar el trabajo voluntario del grupo scout sin burocracia.
> Priorización única: **seguridad/RGPD primero**, y después **minutos/mes ahorrados al kraal**.

---

## 1. Configuración recomendada del tablero (GitHub Projects)

Crea un proyecto Kanban en GitHub (`Projects → New project → Board`) con **5 columnas**:

1. **Ideas / Triage** — cosas que salen en reuniones del kraal o usando la app.
2. **Priorizado** — siguiente tanda lista para coger (máx. 5–6).
3. **En curso** — límite WIP de **2–3 issues** a la vez.
4. **En revisión (PR)** — PR abierta con CI en verde.
5. **Hecho** — mergeada a `main`.

**Campos mínimos:**
- `Prioridad`: `P0 Seguridad/Prod`, `P1 Alto ahorro`, `P2 Mejora`, `P3 Algún día`
- `Módulo`: `Miembros`, `Eventos`, `Tesorería`, `Planes/MSC`, `Portal`, `Infra/CI`
- `Tamaño`: `S (<2h)`, `M (medio día)`, `L (dividir)`

**Protección de rama `main`** (`Settings → Branches → Branch protection rules`):
- Requerir Pull Request antes de mergear.
- Requerir checks en verde: `PHP Pint (estilo)`, `Pest (tests backend)`, `Vite build (Vue 3)`.

---

## 2. Forma de trabajar con TDD (versión pragmática)

1. **Bugs y seguridad (TDD estricto)**: escribe primero el test Pest que reproduce el fallo / el `403` esperado → compruébalo en rojo → implementa el fix → pásalo a verde.
2. **Lógica pura de dominio (`tests/Unit/`)**: cálculos de ratios, cuotas/descuentos, paso de rama, exportaciones y comparativas de presupuesto en tests unitarios rápidos.
3. **Features nuevas (Outside-in TDD)**: antes de tocar controlador o Vue, escribe 3 tests Pest mínimos:
   - *Happy path* (flujo completo y persistencia).
   - *Validación* (entradas inválidas).
   - *Autorización cruzada* (otro rol o responsable de otra rama → `403`).

---

## 3. Backlog inicial listo para subir a GitHub Issues

### P0 — Seguridad, RGPD y Producción

- [x] **[Tech] Corregir huecos de autorización en PDFs de eventos, presupuestos y dashboard de tesorería** *(Paquete 2 — implementado con TDD)*
  - `EventPdfController::authorization` y `downloadZip` con Policy + `canSeeAttendeeHealthData` + `activitylog`.
  - Restringir `canSeeAttendeeHealthData` para que `tesoreria` e `intendencia` no accedan a fichas médicas.
  - Añadir `$this->authorize('view', $event)` y `visibleTo()` en `EventController::show`.
  - Crear `BudgetPolicy` y proteger `BudgetController` y `TreasuryDashboardController`.
  - Restringir MIME types en `UpdateHealthRecordRequest::attachment`.

- [ ] **[Tech] Sustituir `php artisan serve` en producción (Render) y no silenciar migraciones**
  - **Módulo:** Infra/CI · **Tamaño:** M
  - Cambiar arranque de `Dockerfile`/`docker/entrypoint.sh` a FrankenPHP o Nginx + PHP-FPM para evitar bloqueos al generar PDFs concurrentes.
  - Quitar `|| true` de `php artisan migrate --force` para detectar fallos en despliegue.
  - Documentar o configurar ejecución de `queue:work` y `schedule:run` en Render.

### P1 — Alto ahorro de tiempo para los responsables

- [x] **[Feat] Conectar avisos de WhatsApp a datos reales en `Events/Show` y filtrar pendientes de autorización** *(implementado con TDD)*
  - **Módulo:** Eventos · **Tamaño:** M
  - Adaptar `WhatsAppCircularModal.vue` para recibir datos reales del evento (`title`, `location`, fechas, enlace de inscripción, `group.short_name`) en lugar de valores de ejemplo.
  - Integrarlo en `Events/Show.vue` con filtro «Solo sin autorización entregada» para mandar recordatorios por `wa.me` en 1 clic.

- [x] **[Feat] Asistente de «Paso de rama» masivo al inicio de curso** *(implementado con TDD)*
  - **Módulo:** Miembros · **Tamaño:** M
  - Pantalla de vista previa que sugiere cambios de sección según fecha de nacimiento (Castores → Lobatos → Rangers → Pioneros → Rutas), permitiendo excepciones manuales y aplicando todo en 1 clic con registro en `activitylog`.

- [x] **[Feat] Duplicar salidas y campamentos de cursos anteriores** *(implementado con TDD)*
  - **Módulo:** Eventos · **Tamaño:** S
  - Botón «Duplicar evento» en `Events/Show` que clona estructura (ramas, checklist base, actividades vinculadas y presupuesto plantilla) con nuevas fechas, sin copiar inscripciones ni firmas antiguas.

- [x] **[Feat] Hoja médica rápida en pantalla (móvil) con llamada directa de emergencia** *(implementado con TDD)*
  - **Módulo:** Eventos · **Tamaño:** S
  - Vista compacta dentro de `Events/Show` (respetando `canSeeAttendeeHealthData` + `activitylog`) con filtro «Solo con alergias/medicación» y botón `tel:` al contacto familiar.

- [x] **[Feat] Unificar cobros de eventos con `ChargeAssignmentService` (descuento de hermanos opcional)** *(implementado con TDD)*
  - **Módulo:** Tesorería · **Tamaño:** S
  - Reemplazar la lógica duplicada en `EventChargeController` por `ChargeAssignmentService` y añadir checkbox «Aplicar descuento de hermanos» al crear el cobro de un campamento.

- [x] **[Feat] Recibo rápido de pago en efectivo (PDF / confirmación WhatsApp)** *(implementado con TDD)*
  - **Módulo:** Tesorería · **Tamaño:** S
  - Botón en cada fila pagada de `Charges/Show` para descargar justificante PDF o enviar confirmación rápida por WhatsApp a la familia.

### P2 — Arquitectura, calidad y mantenibilidad

- [ ] **[Tech] Añadir análisis estático: Larastan (PHPStan nivel 5) y ESLint para Vue 3 en CI**
  - **Módulo:** Infra/CI · **Tamaño:** M
  - Incorporar `larastan/larastan` y ESLint al workflow `.github/workflows/ci.yml`.

- [ ] **[Tech] Sacar mutación de BD de `EventController::show` y adelgazar controladores grandes**
  - **Módulo:** Eventos / Transversal · **Tamaño:** M
  - Dejar de escribir en BD (`autoEnrollMembers`) dentro de un `GET`.
  - Extraer `EventPreparationService`, `DashboardSummaryService` y `MemberCsvExporter`.
  - Reemplazar las consultas en bucle de `TreasuryDashboardController` por agregaciones SQL.

- [ ] **[Tech] Trocear `Pages/Events/Show.vue` (699 líneas) en subcomponentes bajo `Components/Events/`**
  - **Módulo:** Eventos · **Tamaño:** M
  - Extraer `PreparationPanel.vue`, `CampRatioCard.vue`, `EnrollmentTable.vue`, `ChecklistSection.vue` y `ActivitiesSchedule.vue`.

- [ ] **[Tech] Decidir portada pública definitiva y retirar borradores (`HomeAlt` / `HomeHybrid`)**
  - **Módulo:** Web pública · **Tamaño:** S
  - Mantener una sola portada en producción y eliminar las variantes descartadas.
