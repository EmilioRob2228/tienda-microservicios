import { Injectable } from '@angular/core';

export interface Usuario {
  id: number;
  nombre: string;
  correo: string;
  rol: string;
}

@Injectable({ providedIn: 'root' })
export class SesionService {
  usuario: Usuario | null = JSON.parse(localStorage.getItem('usuario') || 'null');

  guardar(token: string, usuario: Usuario) {
    localStorage.setItem('token', token);
    localStorage.setItem('usuario', JSON.stringify(usuario));
    this.usuario = usuario;
  }

  cerrar() {
    localStorage.removeItem('token');
    localStorage.removeItem('usuario');
    this.usuario = null;
  }
}
