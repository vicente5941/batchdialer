# BatchDialer Pro
## Sistema de Call Center con SignalWire REST API + PHP + MySQL

---

## 📁 Estructura del proyecto

```
batchdialer/
├── config.php                  # Configuración central
├── index.php                   # Redirección inteligente
├── login.php                   # Página de login
├── logout.php                  # Cierre de sesión
├── database.sql                # Esquema de base de datos
├── dialer_daemon.php           # Script de marcación automática
│
├── lib/
│   ├── Database.php            # PDO singleton
│   ├── SignalWire.php          # Cliente REST API SignalWire
│   ├── Auth.php                # Autenticación y sesiones
│   ├── Dialer.php              # Motor de marcación
│   └── helpers.php             # Funciones utilitarias
│
├── api/
│   ├── webhook.php             # Receptor eventos SignalWire
│   ├── status_callback.php     # Callback de estado de llamadas
│   ├── twiml.php               # TwiML dinámico (conecta al agente)
│   ├── recording_callback.php  # Callback de grabaciones
│   └── ajax.php                # Endpoint AJAX del frontend
│
├── admin/
│   ├── dashboard.php           # Dashboard administrador
│   ├── campaigns.php           # Gestión de campañas + CSV upload
│   ├── leads.php               # Listado y filtros de leads
│   ├── calls.php               # Reporte de llamadas + exportar CSV
│   ├── agents.php              # Gestión de agentes
│   ├── numbers.php             # Gestión de números/Caller ID
│   └── settings.php            # Configuración SignalWire + ngrok
│
├── agent/
│   └── dashboard.php           # Panel del agente
│
└── logs/                       # Logs automáticos (se crea solo)
    ├── webhook_YYYY-MM-DD.log
    ├── status_callback_YYYY-MM-DD.log
    ├── twiml_YYYY-MM-DD.log
    └── recordings_YYYY-MM-DD.log
```

---

## ⚙️ Instalación paso a paso

### 1. Copiar archivos a XAMPP

```bash
cp -r batchdialer/ C:/xampp/htdocs/
# O en Linux:
cp -r batchdialer/ /var/www/html/
```

### 2. Importar base de datos

```bash
mysql -u root batchdialer < batchdialer/database.sql
```

O desde phpMyAdmin: crear DB `batchdialer` e importar `database.sql`

### 3. Configurar credenciales en config.php

```php
// Opción A: editar config.php directamente
define('SW_PROJECT_ID', 'tu-project-id');
define('SW_API_TOKEN',  'tu-api-token');
define('SW_SPACE_URL',  'tu-space.signalwire.com');
define('PUBLIC_URL',    'https://abc123.ngrok-free.app');
```

```bash
# Opción B: variables de entorno (recomendado)
export SW_PROJECT_ID="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
export SW_API_TOKEN="PTxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
export SW_SPACE_URL="yourspace.signalwire.com"
export PUBLIC_URL="https://abc123.ngrok-free.app"
```

O desde el Panel Admin → Ajustes (más cómodo).

### 4. Iniciar ngrok

```bash
ngrok http 80 --host-header=rewrite
# Copiar la URL https://abc123.ngrok-free.app
# Pegarla en Admin → Ajustes → URL ngrok
```

### 5. Iniciar el dialer daemon

```bash
# Modo daemon continuo (recomendado)
php /ruta/batchdialer/dialer_daemon.php

# O con cron (cada minuto)
* * * * * php /ruta/batchdialer/dialer_daemon.php >> /var/log/batchdialer.log 2>&1
```

---

## 🔐 Credenciales por defecto

| Usuario | Email | Password | Rol |
|---------|-------|----------|-----|
| Administrador | admin@batchdialer.local | Admin123! | admin |
| Agente Demo | agente@batchdialer.local | Admin123! | agent |

**⚠️ CAMBIAR LOS PASSWORDS DESPUÉS DE INSTALAR**

---

## 📡 Flujo de una llamada

```
1. dialer_daemon.php detecta agente disponible
       ↓
2. Busca lead pendiente en la campaña asignada
       ↓
3. POST a SignalWire REST API → /Calls.json
   - To: teléfono del lead
   - From: Caller ID de la campaña
   - Url: https://ngrok.../api/twiml.php
   - StatusCallback: https://ngrok.../api/status_callback.php
       ↓
4. SignalWire marca el teléfono del lead
       ↓
5. Si contesta → SignalWire ejecuta twiml.php
   - twiml.php lee la DB para saber qué agente asignar
   - Retorna TwiML con <Dial><Number>tel_agente</Number></Dial>
   - O <Dial><Sip>sip:usuario@space.signalwire.com</Sip></Dial>
       ↓
6. SignalWire conecta al lead con el agente (softphone/celular)
       ↓
7. Al terminar → SignalWire hace POST a status_callback.php
   - Actualiza estado en DB
   - Libera al agente
       ↓
8. Agente guarda disposición en el panel web
       ↓
9. dialer_daemon.php detecta agente disponible de nuevo → repite
```

---

## 🎧 Configurar Softphone (Zoiper / MicroSIP)

### Opción A: SIP directo
```
Servidor:  tu-space.signalwire.com
Puerto:    5060 (UDP) o 5061 (TLS)
Usuario:   el sip_username configurado en el agente
Password:  el sip_password configurado en el agente
Dominio:   tu-space.signalwire.com
```

### Opción B: Número de teléfono directo
- No requiere SIP
- El sistema llama al celular/teléfono del agente cuando el lead contesta
- Configurar `phone_number` del agente en Admin → Agentes

---

## 📋 Formato CSV para leads

```csv
first_name,last_name,phone,email,company,notes
Juan,Pérez,+525512345678,juan@email.com,Empresa SA,Cliente VIP
María,García,5551234567,maria@email.com,,
```

**Columnas aceptadas (en cualquier idioma):**
- `phone` / `telefono` / `numero` → REQUERIDO
- `first_name` / `nombre` / `name`
- `last_name` / `apellido` / `apellidos`
- `email` / `correo`
- `company` / `empresa`
- `notes` / `notas`

Los números se formatean automáticamente a E.164:
- `5512345678` → `+525512345678` (México)
- `15551234567` → `+15551234567` (USA)

---

## 🔗 URLs de Webhook (usar SIEMPRE la URL pública de ngrok)

| Endpoint | URL |
|----------|-----|
| Webhook general | `https://tu-ngrok.ngrok-free.app/api/webhook.php` |
| Status Callback | `https://tu-ngrok.ngrok-free.app/api/status_callback.php` |
| TwiML | `https://tu-ngrok.ngrok-free.app/api/twiml.php` |
| Grabaciones | `https://tu-ngrok.ngrok-free.app/api/recording_callback.php` |

---

## 🧪 Probar la API de SignalWire manualmente

```bash
curl -X POST https://TU-SPACE.signalwire.com/api/laml/2010-04-01/Accounts/TU-PROJECT-ID/Calls.json \
  -u "TU-PROJECT-ID:TU-API-TOKEN" \
  -d "To=+525512345678" \
  -d "From=+525500000000" \
  -d "Url=https://tu-ngrok.ngrok-free.app/api/twiml.php" \
  -d "StatusCallback=https://tu-ngrok.ngrok-free.app/api/status_callback.php" \
  -d "StatusCallbackMethod=POST" \
  -d "Timeout=30"
```

---

## 📊 Estados de leads

| Estado | Descripción |
|--------|-------------|
| `pending` | Listo para marcar |
| `calling` | Llamada en curso |
| `contacted` | Agente habló con el lead |
| `no_answer` | No contestó (se reintentará) |
| `busy` | Ocupado (se reintentará) |
| `callback` | Programado para llamar después |
| `do_not_call` | No llamar más |
| `failed` | Error técnico |

---

## 🐛 Debugging

Los logs se guardan automáticamente en `/logs/`:

```bash
# Ver webhooks en tiempo real
tail -f logs/webhook_$(date +%Y-%m-%d).log

# Ver status callbacks
tail -f logs/status_callback_$(date +%Y-%m-%d).log

# Ver TwiML generado
tail -f logs/twiml_$(date +%Y-%m-%d).log
```

---

## ✅ Checklist de configuración

- [ ] Base de datos importada
- [ ] Credenciales SignalWire configuradas
- [ ] ngrok iniciado y URL actualizada en config
- [ ] Al menos un número de teléfono agregado en Admin → Números
- [ ] Al menos una campaña creada y activada
- [ ] Leads importados vía CSV
- [ ] Al menos un agente creado con teléfono o SIP configurado
- [ ] Agente asignado a la campaña
- [ ] dialer_daemon.php ejecutándose
- [ ] Agente logueado y en estado "Disponible"
