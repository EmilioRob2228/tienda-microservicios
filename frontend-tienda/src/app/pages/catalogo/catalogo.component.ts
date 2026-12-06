import { Component, OnInit } from '@angular/core';
import { CurrencyPipe } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { catchError, forkJoin, of } from 'rxjs';
import { ApiService, Producto } from '../../api.service';

@Component({
  selector: 'app-catalogo',
  imports: [FormsModule, RouterLink, CurrencyPipe],
  templateUrl: './catalogo.component.html'
})
export class CatalogoComponent implements OnInit {
  productos: Producto[] = [];
  categorias: string[] = [];
  promedios: Record<number, number> = {};
  busqueda = '';
  categoria = '';
  orden = 'destacados';
  error = '';

  constructor(private api: ApiService) {}

  ngOnInit() {
    this.api.productos().subscribe({
      next: (productos) => {
        this.productos = productos;
        this.categorias = [...new Set(productos.map((p) => p.categoria))];
        this.cargarPromedios();
      },
      error: () => (this.error = 'No se pudo cargar el catálogo')
    });
  }

  cargarPromedios() {
    const consultas = this.productos.map((p) => this.api.resenas(p.id).pipe(catchError(() => of({ promedio: 0 }))));
    forkJoin(consultas).subscribe((resultados) => {
      resultados.forEach((r, i) => (this.promedios[this.productos[i].id] = r.promedio));
    });
  }

  get filtrados() {
    const texto = this.busqueda.toLowerCase();
    const lista = this.productos.filter(
      (p) => p.nombre.toLowerCase().includes(texto) && (!this.categoria || p.categoria === this.categoria)
    );
    if (this.orden === 'menor') return [...lista].sort((a, b) => a.precio - b.precio);
    if (this.orden === 'mayor') return [...lista].sort((a, b) => b.precio - a.precio);
    return lista;
  }

  estrellas(promedio: number) {
    const llenas = Math.round(promedio);
    return '★'.repeat(llenas) + '☆'.repeat(5 - llenas);
  }
}
