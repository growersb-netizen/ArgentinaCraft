# CLAUDE.md — ArgentinaCraft
- Idioma: español rioplatense. Texto para jugadores: corto, claro, apto niños; sin cajas ASCII.
- Motor: Axolotl-PM (ver docs/decisions/0001-motor.md). Un solo motor activo.
- `content/*.json` son fuente de verdad de diseño; el plugin debe leerlos y validarlos.
- `runtime/` es generado y está en .gitignore: nunca commitear mundos/jugadores.
- No documentar funcionalidades que no existan; actualizar REQUIREMENTS_MATRIX.md con cada cambio.
- ArgentinaCraft no se conecta con otros proyectos empresariales. Sin pagos reales ni monetización.
- No afirmar "funciona" sin prueba de arranque/conexión real.
