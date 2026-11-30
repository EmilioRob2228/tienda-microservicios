import { inject } from '@angular/core';
import { Router, Routes } from '@angular/router';
import { SesionService } from './sesion.service';
import { LoginComponent } from './pages/login/login.component';
import { CatalogoComponent } from './pages/catalogo/catalogo.component';
import { ProductoComponent } from './pages/producto/producto.component';
import { CarritoComponent } from './pages/carrito/carrito.component';
import { PedidosComponent } from './pages/pedidos/pedidos.component';

const requiereSesion = () => inject(SesionService).usuario ? true : inject(Router).parseUrl('/login');

export const routes: Routes = [
  { path: '', component: CatalogoComponent },
  { path: 'login', component: LoginComponent },
  { path: 'producto/:id', component: ProductoComponent },
  { path: 'carrito', component: CarritoComponent, canActivate: [requiereSesion] },
  { path: 'pedidos', component: PedidosComponent, canActivate: [requiereSesion] },
  { path: '**', redirectTo: '' }
];
