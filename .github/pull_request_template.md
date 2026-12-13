## Resumen

<!-- Explica brevemente qué cambia esta PR y qué problema resuelve. -->

Cierra #<!-- número de issue -->

## Tipo de cambio

- [ ] Mejora funcional (`feat`)
- [ ] Corrección de bug (`fix`)
- [ ] Seguridad / RGPD (`security`)
- [ ] Arquitectura / refactor / CI (`chore` / `refactor`)

## Checklist antes de pedir revisión / merge

- [ ] **TDD / Tests**: incluye tests Pest de los flujos tocados (y test de autorización cruzada `403` si aplica).
- [ ] **Estilo PHP**: pasado `vendor/bin/pint --dirty` sin cambios pendientes.
- [ ] **Build frontend**: `npm run build` compila sin errores.
- [ ] **Idioma**: toda la UI visible nueva/editada está 100 % en español; código y BD en inglés.
- [ ] **Datos de menores / RGPD**: pasa por Policy y registra `activitylog` si lee/escribe datos sensibles.
- [ ] **Documentación**: actualizados `docs/ESTADO.md`, `docs/ROADMAP.md` y/o `CHANGES.md` (si hay migración aditiva o cambio de núcleo).
