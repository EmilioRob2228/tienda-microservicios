import os
from datetime import datetime

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from pymongo import MongoClient

app = FastAPI(title="API de Reseñas")

cliente = MongoClient(os.getenv("MONGO_URL", "mongodb://localhost:27017"))
coleccion = cliente["resenas_db"]["resenas"]


class Resena(BaseModel):
    producto_id: int
    usuario_id: int
    nombre_usuario: str | None = None
    calificacion: int
    comentario: str


@app.get("/api/resenas/producto/{producto_id}")
def listar(producto_id: int):
    resenas = []
    for r in coleccion.find({"producto_id": producto_id}).sort("fecha", -1):
        r["id"] = str(r.pop("_id"))
        r["fecha"] = r["fecha"].isoformat()
        resenas.append(r)

    promedio = round(sum(r["calificacion"] for r in resenas) / len(resenas), 1) if resenas else 0
    return {"producto_id": producto_id, "promedio": promedio, "total": len(resenas), "resenas": resenas}


@app.post("/api/resenas", status_code=201)
def crear(datos: Resena):
    if datos.calificacion < 1 or datos.calificacion > 5:
        raise HTTPException(status_code=400, detail="La calificación debe ser de 1 a 5")
    if not datos.comentario.strip():
        raise HTTPException(status_code=400, detail="El comentario no puede estar vacío")

    documento = datos.model_dump()
    documento["fecha"] = datetime.now()
    resultado = coleccion.insert_one(documento)

    documento["id"] = str(resultado.inserted_id)
    documento.pop("_id", None)
    documento["fecha"] = documento["fecha"].isoformat()
    return documento
