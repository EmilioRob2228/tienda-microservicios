import { Component, OnInit } from '@angular/core';
import { CurrencyPipe, DatePipe } from '@angular/common';
import { catchError, of } from 'rxjs';
import { ApiService, Pedido } from '../../api.service';
import { SesionService } from '../../sesion.service';

@Component({
  selector: 'app-pedidos',
  imports: [CurrencyPipe, DatePipe],
  templateUrl: './pedidos.component.html'
})
export class PedidosComponent implements OnInit {
  pedidos: Pedido[] = [];
  pagos: Record<number, string> = {};
  rastreos: Record<number, string> = {};

  constructor(private api: ApiService, private sesion: SesionService) {}

  ngOnInit() {
    this.api.pedidos(this.sesion.usuario!.id).subscribe((pedidos) => {
      this.pedidos = pedidos;
      pedidos.forEach((p) => {
        this.api
          .pago(p.id)
          .pipe(catchError(() => of(null)))
          .subscribe((pago) => (this.pagos[p.id] = pago ? pago.estado : 'sin pago'));
        if (p.guia) {
          this.api
            .rastreo(p.guia)
            .pipe(catchError(() => of(null)))
            .subscribe((r) => (this.rastreos[p.id] = r ? r.estado : '-'));
        }
      });
    });
  }
}
