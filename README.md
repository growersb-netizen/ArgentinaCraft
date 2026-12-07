# 🇦🇷 ArgentinaCraft

> **Explorá Argentina en Minecraft Bedrock Edition**

Un servidor Minecraft Bedrock multiplayer que recrea Argentina como una experiencia interactiva de turismo y exploración. Visitá provincias, descubrí landmarks históricos, completá misiones y coleccioná sellos en tu pasaporte de explorador.


> ⚠️ **Estado real (2026-12-06): pre-alfa, no está en producción.** Los ítems marcados ✅ del roadmap y de la tabla de provincias describen diseño/estructura, no funcionalidad probada. Estado verificable: [PROJECT_STATE.md](PROJECT_STATE.md) y [REQUIREMENTS_MATRIX.md](REQUIREMENTS_MATRIX.md). Motor: Axolotl-PM (PocketMine-MP original está sin soporte). Aternos y las guías de `docs/` basadas en el PHP de apt están desactualizadas.

---

## 🎮 ¿Qué es ArgentinaCraft?

ArgentinaCraft es un servidor de turismo virtual donde los jugadores pueden:

- 🗺️ **Explorar** 4 provincias argentinas (y más en el futuro)
- 🏛️ **Visitar** landmarks famosos como el Obelisco, Caminito, La Bombonera y las Cataratas del Iguazú
- 📖 **Coleccionar** sellos en su Pasaporte Argentino
- 🎯 **Completar** misiones de exploración y turismo
- 🪙 **Ganar** Monedas Turísticas
- 🏆 **Desbloquear** logros y rangos de explorador
- 🗣️ **Aprender** historia y cultura argentina a través de NPCs

---

## 🗺️ Provincias Disponibles (v1.0)

| Provincia | Landmarks | Estado |
|-----------|-----------|--------|
| 🏙️ Buenos Aires | Obelisco, Caminito, La Bombonera | Construida por script (sin probar con cliente real) |
| 🏔️ Córdoba | Sierras, Villa Carlos Paz, Lagos | Construida por script (sin probar con cliente real) |
| 🌿 Misiones | Cataratas del Iguazú, Selva | Construida por script (sin probar con cliente real) |
| 🍇 Mendoza | Viñedos, Andes, Aconcagua | Construida por script (sin probar con cliente real) |

---

## 🚀 Inicio Rápido

### Para Jugadores:
```
1. Abrir Minecraft Bedrock Edition
2. Jugar → Servidores → Agregar Servidor
3. IP: [VER DISCORD/ANUNCIO]
4. Puerto: 19132
5. ¡Conectar!
```

### Para Administradores:
```bash
# Ver documentación completa
docs/DEPLOYMENT.md  ← Cómo desplegar (VPS o panel Pterodactyl)
docs/RUNBOOK.md     ← Operación diaria, backups, problemas
docs/HOSTING.md     ← Opciones de hosting evaluadas
(el resto de docs/ es histórico; ver el aviso al inicio de cada uno)
```

---

## ⌨️ Comandos del Juego

| Comando | Descripción |
|---------|-------------|
| `/hub` | Volver al HUB principal |
| `/provincia <nombre>` | Ir a una provincia |
| `/landmark <nombre>` | Ir a un landmark |
| `/pasaporte` | Ver tu pasaporte de explorador |
| `/monedas` | Ver tus monedas turísticas |
| `/logros` | Ver tus logros |
| `/acinfo` | Info del servidor |

**Provincias:** `buenos_aires` | `cordoba` | `misiones` | `mendoza`

---

## 📁 Estructura del Proyecto

```
ArgentinaCraft/
├── server/                     ← Configuración del servidor
├── worlds/                     ← Mundos Minecraft
│   ├── hub/                    ← HUB principal (ArgentinaCraft Plaza)
│   ├── buenos_aires/           ← Provincia Buenos Aires
│   ├── cordoba/                ← Provincia Córdoba
│   ├── misiones/               ← Provincia Misiones
│   └── mendoza/                ← Provincia Mendoza
├── plugins/
│   └── ArgentinaCraft_Core/    ← Plugin principal (PHP)
├── behavior_packs/             ← Addons Bedrock (JS)
├── resource_packs/             ← Texturas y UI
├── npc/dialogues/              ← Diálogos de NPCs
├── quests/                     ← Sistema de misiones
├── achievements/               ← Sistema de logros
├── economy/                    ← Sistema de economía
├── teleport_system/            ← Configuración de teletransportes
├── docs/                       ← Documentación completa
├── deployment/                 ← Scripts de deploy
└── backups/                    ← Carpeta de backups
```

---

## 🛠️ Stack Tecnológico

| Componente | Tecnología |
|-----------|-----------|
| Servidor | Axolotl-PM 5.52 (fork de PocketMine) |
| Plataforma | Minecraft Bedrock Edition |
| Lenguaje (Server) | PHP 8.3 |
| Lenguaje (Addon) | JavaScript (GameTest API) |
| Hosting | Pendiente de decisión (ver docs/HOSTING.md) |
| Compatibilidad | Android, iOS, Windows, Tablets |

---

## 🗓️ Roadmap

Ver [ROADMAP.md](ROADMAP.md) y [REQUIREMENTS_MATRIX.md](REQUIREMENTS_MATRIX.md) para el estado real, y [CHANGELOG.md](CHANGELOG.md).

---

## 📄 Documentación

| Archivo | Descripción |
|---------|-------------|
| [INSTALLATION.md](docs/INSTALLATION.md) | Instalación del servidor |
| [SERVER_SETUP.md](docs/SERVER_SETUP.md) | Configuración del servidor |
| [ATERNOS_SETUP.md](docs/ATERNOS_SETUP.md) | Deploy en Aternos |
| [ORACLE_DEPLOYMENT.md](docs/ORACLE_DEPLOYMENT.md) | Deploy en Oracle Cloud |
| [MOBILE_CONNECTION_GUIDE.md](docs/MOBILE_CONNECTION_GUIDE.md) | Guía para mobile |
| [ADMIN_COMMANDS.md](docs/ADMIN_COMMANDS.md) | Comandos de admin |
| [EXPANSION_GUIDE.md](docs/EXPANSION_GUIDE.md) | Guía de expansión |
| [BACKUP_SYSTEM.md](docs/BACKUP_SYSTEM.md) | Sistema de backups |
| [PERFORMANCE_OPTIMIZATION.md](docs/PERFORMANCE_OPTIMIZATION.md) | Optimización |
| [FUTURE_PROVINCES.md](docs/FUTURE_PROVINCES.md) | Provincias futuras |

---

## 🎨 Filosofía de Diseño

- **Aventurero** — El jugador siempre tiene algo nuevo que descubrir
- **Educativo** — Los NPCs enseñan historia y geografía argentina real
- **Optimizado** — Funciona bien en phones/tablets de gama media
- **Modular** — Agregar provincias sin romper lo que ya existe
- **Mobile-First** — Diseñado para jugadores en dispositivos móviles

---

*Hecho con ❤️ para Argentina 🇦🇷*
