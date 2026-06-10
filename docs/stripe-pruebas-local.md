# Stripe en local

## Configuracion aplicada

- Pago manual:
  - `700 BOB`
- Stripe de prueba:
  - `100 USD`
- URL local esperada:
  - `http://127.0.0.1:8000`

## Variables ya preparadas en `.env`

- `STRIPE_KEY`
- `STRIPE_SECRET`
- `STRIPE_CURRENCY=usd`
- `STRIPE_AMOUNT=10000`
- `STRIPE_WEBHOOK_SECRET=` pendiente

## Que falta para terminar la prueba real

Hace falta completar el webhook secret y exponer tu Laravel local para que Stripe pueda enviar eventos a:

`POST /stripe/webhook`

Ruta completa esperada:

`http://127.0.0.1:8000/stripe/webhook`

Como Stripe no puede llamar directamente a `localhost`, tienes dos caminos:

1. Stripe CLI
2. Ngrok o Cloudflare Tunnel

## Opcion recomendada: Stripe CLI

### 1. Inicia Laravel

```powershell
cd C:\Users\pedro\Desktop\CUP_FICCT\cup-ficct
php artisan serve
```

### 2. Reenvia eventos a tu app local

```powershell
stripe listen --forward-to http://127.0.0.1:8000/stripe/webhook
```

Ese comando te devolvera un valor parecido a:

`whsec_xxxxxxxxxxxxxxxxx`

Ese valor debes pegarlo en:

```env
STRIPE_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxxx
```

### 3. Eventos que debe escuchar el webhook

Si lo haces desde el dashboard de Stripe, usa:

- Ambito: `Tu cuenta`
- Tipo: `Punto de conexion de webhook`
- Eventos elegidos:
  - `checkout.session.completed`
  - `payment_intent.succeeded`
  - `payment_intent.payment_failed`

## Opcion alternativa: Ngrok

Si prefieres ngrok:

```powershell
ngrok http 8000
```

Luego configuras en Stripe una URL publica como:

`https://tu-url-publica.ngrok-free.app/stripe/webhook`

y copias el `Signing secret` en:

```env
STRIPE_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxxx
```

## Tarjeta de prueba sugerida

Para Checkout de Stripe en pruebas:

- Numero: `4242 4242 4242 4242`
- Fecha: cualquier fecha futura
- CVC: cualquier 3 digitos
- Codigo postal: cualquiera

## Flujo esperado

1. El postulante entra a `Pago de inscripcion`
2. Elige `Pagar con Stripe`
3. Stripe abre Checkout
4. Se completa el pago con tarjeta de prueba
5. Stripe envia webhook
6. El pago pasa a `VALIDADO`
7. El postulante queda con `estado_pago = APROBADO`

## Nota

Si luego quieres unificar todo en una sola moneda:

- Manual y Stripe en `BOB`, o
- Manual y Stripe en `USD`

por ahora se dejo separado para que la prueba con Stripe sea mas estable.
