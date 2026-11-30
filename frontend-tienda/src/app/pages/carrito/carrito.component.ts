import { Component, OnInit } from '@angular/core';
import { CurrencyPipe } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { switchMap } from 'rxjs';
import { ApiService, Carrito, Pedido, mensajeError } from '../../api.service';
import { SesionService } from '../../sesion.service';

@Component({
  selector: 'app-carrito',
  imports: [FormsModule, CurrencyPipe, RouterLink],
  templateUrl: './carrito.component.html'
})
export class CarritoComponent implements OnInit {
  carrito: Carrito = { usuario_id: 0, items: [], total: 0 };
  codigoPostal = '';
  direccion = '';
  metodoPago = 'tarjeta';
  envio: { costo_envio: number; dias_estimados: number } | null = null;
  confirmado: Pedido | null = null;
  procesando = false;
  error = '';

  constructor(private api: ApiService, private sesion: SesionService) {}

  get usuarioId() {
    return this.sesion.usuario!.id;
  }

  get cantidadTotal() {
    return this.carrito.items.reduce((suma, i) => suma + i.cantidad, 0);
  }

  ngOnInit() {
    this.cargar();
  }

  cargar() {
    this.api.carrito(this.usuarioId).subscribe((c) => (this.carrito = c));
  }

  vaciar() {
    this.api.vaciarCarrito(this.usuarioId).subscribe(() => {
      this.envio = null;
      this.cargar();
    });
  }

  cotizar() {
    this.error = '';
    this.api.cotizarEnvio(this.codigoPostal, this.cantidadTotal).subscribe({
      next: (r) => (this.envio = r),
      error: (err) => (this.error = mensajeError(err))
    });
  }

  pagar() {
    if (!this.envio) return;
    this.error = '';
    this.procesando = true;

    this.api
      .crearPedido({
        usuario_id: this.usuarioId,
        productos: this.carrito.items,
        direccion: this.direccion,
        codigo_postal: this.codigoPostal,
        costo_envio: this.envio.costo_envio
      })
      .pipe(
        switchMap((pedido) =>
          this.api.procesarPago({ pedido_id: pedido.id, monto: pedido.total, metodo_pago: this.metodoPago })
        )
      )
      .subscribe({
        next: (pago) => {
          if (pago.estado !== 'aprobado') {
            this.procesando = false;
            this.error = pago.mensaje;
            return;
          }
          this.api.pedidos(this.usuarioId).subscribe((pedidos) => {
            this.confirmado = pedidos.find((p) => p.id === pago.pedido_id) || null;
            this.procesando = false;
            this.cargar();
          });
        },
        error: (err) => {
          this.procesando = false;
          this.error = mensajeError(err);
        }
      });
  }
}
