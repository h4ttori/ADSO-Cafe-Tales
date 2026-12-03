# CLAUDE.md

Guía de documentación del proyecto para quien (persona o agente) trabaje aquí.
Este archivo es el punto de entrada: dice dónde vive cada documento y cómo
debe usarse, no repite su contenido.

## Ubicaciones

| Qué es | Dónde está | Formato |
|---|---|---|
| Identidad de marca (nombre, tono, paleta) | `docs/MARCA.md` | una sola fuente, sin fecha |
| Specs de diseño por módulo | `docs/superpowers/specs/YYYY-MM-DD-<modulo>-design.md` | una por módulo, fecha de aprobación |
| Planes de implementación por módulo | `docs/superpowers/plans/YYYY-MM-DD-<modulo>.md` | una por módulo, tareas con pasos TDD |
| Bitácoras de sesión | `docs/bitacora-YYYY-MM-DD.md` | una por sesión relevante, resumen cronológico |
| Documentación funcional original (Java/JSP, pre-migración) | `../DevAI_nw/APP-CafeSIGEV-Laravel/<NN-COD-Modulo>/RT-<Modulo>.md` | fuera de este repo, un RT por módulo |
| README del esqueleto (setup, roles, login) | `README.md` | raíz del repo |

## Políticas de uso

- **Las specs y los planes ya aprobados y mergeados no se editan.** Si un
  módulo necesita un cambio de diseño después de implementado, se escribe un
  documento nuevo con fecha nueva (spec o plan adicional), nunca se reabre el
  original — mismo criterio que con las migraciones de base de datos.
- **Cada módulo nuevo sigue el ciclo:** brainstorming → spec en
  `docs/superpowers/specs/` → plan en `docs/superpowers/plans/` → ejecución
  por tareas → bitácora de la sesión si hubo hallazgos no obvios.
- **Un RT de `../DevAI_nw` es la fuente de verdad funcional, no técnica.**
  Describe el sistema original en Java/JSP; la spec Laravel lo traduce a las
  convenciones de este proyecto (permisos, zonas, Eloquent) y es la spec —no
  el RT— la que gobierna la implementación. Si hay conflicto entre ambos,
  gana la spec Laravel y se anota la discrepancia en la spec misma.
- **Las bitácoras son append-only.** Registran lo que pasó en una sesión
  (decisiones, hallazgos, pendientes) y no se corrigen retroactivamente aunque
  una decisión cambie después — el cambio se documenta en una bitácora o spec
  posterior, enlazando a la anterior.
- **`docs/MARCA.md` no reemplaza ningún RT técnico** — es la capa de marca
  para sustentación/portafolio, por encima de la documentación técnica.
