# ADR 0001 — Motor del servidor

**Fecha:** 2026-12-06 · **Estado:** provisional (falta prueba de arranque y conexión)

## Hechos verificados hoy
- `pmmp/PocketMine-MP` está en fin de soporte (README oficial: nadie del equipo actualizará para nuevas versiones de Minecraft).
- `axolotl-pm/PocketMine-MP` está activo: último commit 2026-12-05, base 5.52.1, protocolo `bedrock-1.26.60`, requiere PHP >= 8.1 (8.2+ para construir).
- Existe `PocketMine-MP.phar` descargable en su release `latest` (3.658.191 bytes, sha256 `e041b041…b421`).
- El motor exige extensiones PHP propias: `pmmpthread, chunkutils2, leveldb, crypto, encoding, morton, igbinary, yaml`. **El PHP de apt NO sirve** (las guías previas del repo estaban mal).
- VanillaMine (fork alternativo) tiene docs activas en docs.vanillamine.com; no se evaluó a fondo.
- BDS oficial: no se pudo consultar la página de descarga desde este entorno.

## Decisión provisional
Axolotl-PM por compatibilidad con la API del plugin PHP existente (`api: 5.x`). Un solo motor activo.

## Sin verificar todavía (bloquea "producción")
1. Arranque real del PHAR con un PHP que tenga las extensiones.
2. Conexión de un cliente Bedrock actual (Android/iOS/Windows) con auth Xbox.
3. Origen del binario PHP (pmmp/PHP-Binaries u otra fuente) y su integridad.
4. El hash del PHAR es trust-on-first-use; falta contrastarlo con un checksum publicado.

Fallback si falla: BDS oficial + Script API (el BP en `legacy/bds-reference/` es el punto de partida).
