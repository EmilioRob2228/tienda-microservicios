import random
from datetime import datetime

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

app = FastAPI(title="API de Envíos")

guias = {}


class Cotizacion(BaseModel):
    codigo_postal: str
    cantidad: int = 1
    peso: float | None = None


class Generacion(BaseModel):
    pedido_id: int


@app.post("/api/envios/cotizar")
def cotizar(datos: Cotizacion):
    if len(datos.codigo_postal) != 5 or not datos.codigo_postal.isdigit():
        raise HTTPException(status_code=400, detail="El código postal debe tener 5 dígitos")
    if datos.cantidad < 1:
        raise HTTPException(status_code=400, detail="La cantidad debe ser mayor a 0")

    peso = datos.peso if datos.peso else datos.cantidad * 0.5
    local = datos.codigo_postal.startswith("3")
    base = 79 if local else 129
    costo = round(base + peso * 15, 2)
    dias = 2 if local else 5

    return {"codigo_postal": datos.codigo_postal, "costo_envio": costo, "dias_estimados": dias}


@app.post("/api/envios/generar", status_code=201)
def generar(datos: Generacion):
    guia = f"MX{random.randint(100000000, 999999999)}"
    guias[guia] = {"guia": guia, "pedido_id": datos.pedido_id, "creado_en": datetime.now()}
    return {"guia": guia, "pedido_id": datos.pedido_id, "estado": "preparando"}


@app.get("/api/envios/rastreo/{guia}")
def rastreo(guia: str):
    envio = guias.get(guia)
    if not envio:
        raise HTTPException(status_code=404, detail="Guía no encontrada")

    minutos = (datetime.now() - envio["creado_en"]).total_seconds() / 60
    if minutos < 2:
        estado = "preparando"
    elif minutos < 5:
        estado = "en_transito"
    else:
        estado = "entregado"

    return {"guia": guia, "pedido_id": envio["pedido_id"], "estado": estado}
