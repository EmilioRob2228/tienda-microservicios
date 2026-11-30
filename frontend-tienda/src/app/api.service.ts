import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';

export interface Producto {
  id: number;
  nombre: string;
  descripcion: string;
  precio: number;
  categoria: string;
  imagen_url: string;
}

export interface ItemCarrito {
  producto_id: number;
  nombre: string;
  precio: number;
  cantidad: number;
}

export interface Carrito {
  usuario_id: number;
  items: ItemCarrito[];
  total: number;
}

export interface Resena {
  id: string;
  usuario_id: number;
  nombre_usuario: string | null;
  calificacion: number;
  comentario: string;
  fecha: string;
}

export interface Resenas {
  promedio: number;
  total: number;
  resenas: Resena[];
}

export interface Pedido {
  id: number;
  usuario_id: number;
  productos: ItemCarrito[];
  direccion: string;
  codigo_postal: string;
  subtotal: number;
  costo_envio: number;
  total: number;
  estado: string;
  guia: string | null;
  creado_en: string;
}

export interface Pago {
  id: number;
  pedido_id: number;
  monto: number;
  metodo_pago: string;
  estado: string;
  referencia: string;
  mensaje: string;
}

@Injectable({ providedIn: 'root' })
export class ApiService {
  constructor(private http: HttpClient) {}

  registrar(datos: { nombre: string; correo: string; contrasena: string }) {
    return this.http.post('/api/usuarios/registro', datos);
  }

  login(datos: { correo: string; contrasena: string }) {
    return this.http.post<{ token: string; usuario: any }>('/api/usuarios/login', datos);
  }

  productos() {
    return this.http.get<Producto[]>('/api/productos');
  }

  producto(id: number) {
    return this.http.get<Producto>(`/api/productos/${id}`);
  }

  inventario(productoId: number) {
    return this.http.get<{ disponibles: number }>(`/api/inventario/${productoId}`);
  }

  resenas(productoId: number) {
    return this.http.get<Resenas>(`/api/resenas/producto/${productoId}`);
  }

  crearResena(datos: { producto_id: number; usuario_id: number; nombre_usuario: string; calificacion: number; comentario: string }) {
    return this.http.post('/api/resenas', datos);
  }

  carrito(usuarioId: number) {
    return this.http.get<Carrito>(`/api/carrito/${usuarioId}`);
  }

  agregarAlCarrito(usuarioId: number, item: ItemCarrito) {
    return this.http.post<Carrito>(`/api/carrito/${usuarioId}/agregar`, item);
  }

  vaciarCarrito(usuarioId: number) {
    return this.http.delete(`/api/carrito/${usuarioId}/vaciar`);
  }

  cotizarEnvio(codigoPostal: string, cantidad: number) {
    return this.http.post<{ costo_envio: number; dias_estimados: number }>('/api/envios/cotizar', {
      codigo_postal: codigoPostal,
      cantidad
    });
  }

  rastreo(guia: string) {
    return this.http.get<{ estado: string }>(`/api/envios/rastreo/${guia}`);
  }

  crearPedido(datos: { usuario_id: number; productos: ItemCarrito[]; direccion: string; codigo_postal: string; costo_envio: number }) {
    return this.http.post<Pedido>('/api/pedidos', datos);
  }

  pedidos(usuarioId: number) {
    return this.http.get<Pedido[]>(`/api/pedidos/usuario/${usuarioId}`);
  }

  procesarPago(datos: { pedido_id: number; monto: number; metodo_pago: string }) {
    return this.http.post<Pago>('/api/pagos/procesar', datos);
  }

  pago(pedidoId: number) {
    return this.http.get<Pago>(`/api/pagos/pedido/${pedidoId}`);
  }
}

export function mensajeError(err: any): string {
  return err?.error?.error || err?.error?.detail || 'Ocurrió un error, intenta de nuevo';
}
