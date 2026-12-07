# Opciones de hosting — verificado el 2026-12-06

## Oracle Cloud Always Free (fuente oficial: https://docs.oracle.com/en-us/iaas/Content/FreeTier/resourceref.htm)
**Sigue siendo gratis, pero más chico que lo que decían nuestras guías.**
- Ampere A1 (ARM): hoy **2 OCPU y 12 GB de RAM** en total (1.500 OCPU-horas y 9.000 GB-horas/mes), no 4 OCPU / 24 GB.
- 2 VM AMD `VM.Standard.E2.1.Micro` (1/8 OCPU): demasiado chicas para este servidor (hipótesis, sin medir).
- 200 GB de almacenamiento en bloque, 10 TB/mes de salida.
- **Riesgo real: recuperación por inactividad.** Oracle puede reclamar una instancia si en 7 días el percentil 95 de CPU, la red y (en A1) la memoria están todos por debajo del 20 %. Un servidor con pocos jugadores puede caer en eso.
- Requiere tarjeta para verificar la cuenta. La disponibilidad de capacidad A1 en la región (São Paulo) es variable: no verificado.
- **Pendiente de verificar:** binario PHP del motor para ARM64 (no encontré el nombre del asset en `pmmp/PHP-Binaries`; los intentos `Linux-arm64` y `Linux-aarch64` dieron 404). Sin eso, ARM no se puede usar. En x86_64 está verificado.

## Re-verificación Oracle (2026-12-06, fuente: README oficial de pmmp/PHP-Binaries)
- Binarios oficiales de PHP para PocketMine: solo **Linux x86_64** (`linux64`). Para aarch64 el README menciona únicamente cross-compile a **Android**; no hay binario Linux ARM64 listado. [Seguro]
- Consecuencia: en Oracle **A1 (ARM)** habría que compilar PHP desde fuentes (scripts de pmmp) y no está probado que ese target funcione. No hay estimación de tiempo medida. [Adivinando]
- En Oracle **E2.1.Micro (x86, 1 GB, 1/8 de CPU)** el binario sí corre, pero con 1/8 de CPU el servidor probablemente se trabe con varios jugadores (sin medir). La RAM sí alcanzaría: el servidor en reposo usa ~160 MB (medido). [Probable]
- Además: reclamo por inactividad y tarjeta para registrarse (ver arriba).
- Veredicto: Oracle **no es la vía de menor riesgo** para este proyecto hoy.

## ScalaCube plan gratis — probado por Rodo el 2026-12-06 (capturas del panel)
- El plan gratis **solo permite instalar "Official Bedrock Server"**. PocketMine y Nukkit figuran como **PREMIUM**, y la contraseña de FTP también es premium. [Seguro, visto en el panel]
- Conclusión: **no sirve** para ArgentinaCraft (no se puede subir Axolotl-PM ni el plugin).
- La IP asignada (88.198.230.53) parece de un datacenter alemán: inferencia, no confirmada. [Probable]

## Otras opciones (solo referencias de terceros, sin verificar en fuente oficial)
- Planes gratuitos gestionados (Aternos, Minehut, FalixNodes, ScalaCube): los gestionados **no admiten un plugin propio** de PocketMine/Axolotl, así que no sirven para este proyecto.
- Google Cloud e2-micro (free tier): no hallé fuentes; hay que verificar condiciones y región en la documentación de Google antes de contar con ello.

## Recomendación (hipótesis, pendiente de decisión de Noah)
1. Desarrollo y primeras pruebas: seguir en local/nube de desarrollo (ya funciona).
2. Producción gratis con límites: Oracle A1 **solo si** se resuelve el binario ARM64 y se acepta el riesgo de reclamo por inactividad (mitigable con un proceso liviano de actividad, a evaluar).
3. Si Oracle falla: VPS pago mínimo x86_64 (requiere autorización de gasto).

Fuentes de la búsqueda inicial: unixgaming.org, space-node.net, site2us.com, cybernews.com, hostadvice.com (terceros, discrepan entre sí en las fechas del recorte).
