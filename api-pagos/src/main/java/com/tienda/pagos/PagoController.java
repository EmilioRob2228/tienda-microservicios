package com.tienda.pagos;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Map;
import java.util.UUID;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

@RestController
@RequestMapping("/api/pagos")
public class PagoController {

    private static final List<String> METODOS = List.of("tarjeta", "paypal", "transferencia");
    private static final double LIMITE_APROBACION = 400000;

    private final PagoRepository repositorio;
    private final HttpClient http = HttpClient.newBuilder().version(HttpClient.Version.HTTP_1_1).build();

    @Value("${pedidos.url}")
    private String pedidosUrl;

    public PagoController(PagoRepository repositorio) {
        this.repositorio = repositorio;
    }

    @PostMapping("/procesar")
    public ResponseEntity<?> procesar(@RequestBody Pago solicitud) {
        if (solicitud.getPedidoId() == null || solicitud.getMonto() == null || solicitud.getMetodoPago() == null) {
            return ResponseEntity.badRequest().body(Map.of("error", "pedido_id, monto y metodo_pago son obligatorios"));
        }
        if (!METODOS.contains(solicitud.getMetodoPago())) {
            return ResponseEntity.badRequest().body(Map.of("error", "metodo_pago debe ser: tarjeta, paypal o transferencia"));
        }
        if (solicitud.getMonto() <= 0) {
            return ResponseEntity.badRequest().body(Map.of("error", "El monto debe ser mayor a 0"));
        }

        boolean aprobado = solicitud.getMonto() <= LIMITE_APROBACION;

        Pago pago = new Pago();
        pago.setPedidoId(solicitud.getPedidoId());
        pago.setMonto(solicitud.getMonto());
        pago.setMetodoPago(solicitud.getMetodoPago());
        pago.setEstado(aprobado ? "aprobado" : "rechazado");
        pago.setMensaje(aprobado ? "Pago aprobado" : "Pago rechazado: el monto excede el límite permitido");
        pago.setReferencia("PAY-" + UUID.randomUUID().toString().substring(0, 8).toUpperCase());
        pago.setFecha(LocalDateTime.now());
        repositorio.save(pago);

        if (aprobado) {
            actualizarPedido(pago.getPedidoId());
        }

        return ResponseEntity.status(HttpStatus.CREATED).body(pago);
    }

    @GetMapping("/pedido/{pedidoId}")
    public ResponseEntity<?> consultar(@PathVariable Long pedidoId) {
        List<Pago> pagos = repositorio.findByPedidoIdOrderByIdDesc(pedidoId);
        if (pagos.isEmpty()) {
            return ResponseEntity.status(HttpStatus.NOT_FOUND).body(Map.of("error", "No hay pago para este pedido"));
        }
        return ResponseEntity.ok(pagos.get(0));
    }

    private void actualizarPedido(Long pedidoId) {
        try {
            HttpRequest peticion = HttpRequest.newBuilder()
                    .uri(URI.create(pedidosUrl + "/api/pedidos/" + pedidoId + "/estado"))
                    .header("Content-Type", "application/json")
                    .method("PATCH", HttpRequest.BodyPublishers.ofString("{\"estado\":\"pagado\"}"))
                    .build();
            http.send(peticion, HttpResponse.BodyHandlers.ofString());
        } catch (Exception e) {
            System.err.println("No se pudo actualizar el pedido " + pedidoId + ": " + e.getMessage());
        }
    }
}
