import { Component } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { SesionService } from './sesion.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <div class="barra-aviso">Envíos a todo México</div>
    <header class="encabezado">
      <div class="container d-flex align-items-center gap-4">
        <a class="marca py-3 me-4" routerLink="/"><img src="logo.png" alt="BikeStore" height="20"></a>
        <nav class="menu d-flex gap-4 me-auto">
          <a routerLink="/" routerLinkActive="activo" [routerLinkActiveOptions]="{ exact: true }">Catálogo</a>
          @if (sesion.usuario) {
            <a routerLink="/carrito" routerLinkActive="activo">Carrito</a>
            <a routerLink="/pedidos" routerLinkActive="activo">Mis pedidos</a>
          }
        </nav>
        @if (sesion.usuario) {
          <span class="small">Hola, {{ sesion.usuario.nombre }}</span>
          <button class="btn btn-outline-dark btn-sm" (click)="salir()">Salir</button>
        } @else {
          <a class="btn btn-dark btn-sm" routerLink="/login">Iniciar sesión</a>
        }
      </div>
    </header>
    <main class="container py-4">
      <router-outlet />
    </main>
    <footer class="pie">
      <div class="container d-flex justify-content-between">
        <img src="logo-blanco.png" alt="BikeStore" height="16">
        <span>Arquitectura de microservicios</span>
      </div>
    </footer>
  `
})
export class AppComponent {
  constructor(public sesion: SesionService, private router: Router) {}

  salir() {
    this.sesion.cerrar();
    this.router.navigate(['/login']);
  }
}
