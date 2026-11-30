import { Component, OnInit } from '@angular/core';
import { CurrencyPipe, DatePipe } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { ApiService, Producto, Resenas, mensajeError } from '../../api.service';
import { SesionService } from '../../sesion.service';

@Component({
  selector: 'app-producto',
  imports: [FormsModule, CurrencyPipe, DatePipe],
  templateUrl: './producto.component.html'
})
export class ProductoComponent implements OnInit {
  producto: Producto | null = null;
  disponibles = 0;
  resenas: Resenas = { promedio: 0, total: 0, resenas: [] };
  cantidad = 1;
  calificacion = 5;
  comentario = '';
  mensaje = '';
  error = '';

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private api: ApiService,
    public sesion: SesionService
  ) {}

  ngOnInit() {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.api.producto(id).subscribe({
      next: (p) => (this.producto = p),
      error: () => (this.error = 'Producto no encontrado')
    });
    this.cargarInventario(id);
    this.cargarResenas(id);
  }

  cargarInventario(id: number) {
    this.api.inventario(id).subscribe((r) => (this.disponibles = r.disponibles));
  }

  cargarResenas(id: number) {
    this.api.resenas(id).subscribe((r) => (this.resenas = r));
  }

  agregar() {
    if (!this.sesion.usuario) {
      this.router.navigate(['/login']);
      return;
    }
    if (!this.producto) return;

    this.api
      .agregarAlCarrito(this.sesion.usuario.id, {
        producto_id: this.producto.id,
        nombre: this.producto.nombre,
        precio: this.producto.precio,
        cantidad: this.cantidad
      })
      .subscribe({
        next: () => (this.mensaje = 'Producto agregado al carrito'),
        error: (err) => (this.error = mensajeError(err))
      });
  }

  comentar() {
    if (!this.sesion.usuario || !this.producto) return;

    this.api
      .crearResena({
        producto_id: this.producto.id,
        usuario_id: this.sesion.usuario.id,
        nombre_usuario: this.sesion.usuario.nombre,
        calificacion: Number(this.calificacion),
        comentario: this.comentario
      })
      .subscribe({
        next: () => {
          this.comentario = '';
          this.cargarResenas(this.producto!.id);
        },
        error: (err) => (this.error = mensajeError(err))
      });
  }

  estrellas(n: number) {
    const llenas = Math.round(n);
    return '★'.repeat(llenas) + '☆'.repeat(5 - llenas);
  }
}
