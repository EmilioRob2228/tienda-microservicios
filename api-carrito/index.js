const express = require('express');

const app = express();
app.use(express.json());

const carritos = {};

function resumen(usuarioId) {
  const items = carritos[usuarioId] || [];
  const total = items.reduce((suma, item) => suma + item.precio * item.cantidad, 0);
  return { usuario_id: Number(usuarioId), items, total };
}

app.get('/api/carrito/:usuarioId', (req, res) => {
  res.json(resumen(req.params.usuarioId));
});

app.post('/api/carrito/:usuarioId/agregar', (req, res) => {
  const { producto_id, nombre, precio, cantidad } = req.body;
  if (!producto_id || !cantidad || cantidad < 1) {
    return res.status(400).json({ error: 'producto_id y cantidad (mayor a 0) son obligatorios' });
  }

  const usuarioId = req.params.usuarioId;
  carritos[usuarioId] = carritos[usuarioId] || [];
  const existente = carritos[usuarioId].find((item) => item.producto_id === Number(producto_id));

  if (existente) {
    existente.cantidad += Number(cantidad);
  } else {
    carritos[usuarioId].push({
      producto_id: Number(producto_id),
      nombre: nombre || '',
      precio: Number(precio) || 0,
      cantidad: Number(cantidad)
    });
  }

  res.status(201).json(resumen(usuarioId));
});

app.delete('/api/carrito/:usuarioId/vaciar', (req, res) => {
  carritos[req.params.usuarioId] = [];
  res.json({ mensaje: 'Carrito vaciado', ...resumen(req.params.usuarioId) });
});

app.use((req, res) => res.status(404).json({ error: 'Ruta no encontrada' }));

app.use((err, req, res, next) => res.status(500).json({ error: err.message }));

app.listen(8005, () => console.log('api-carrito escuchando en el puerto 8005'));
