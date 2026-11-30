package main

import (
	"net/http"
	"strconv"
	"sync"

	"github.com/gin-gonic/gin"
)

type Movimiento struct {
	ProductoID int `json:"producto_id"`
	Cantidad   int `json:"cantidad"`
}

var (
	inventario = map[int]int{1: 15, 2: 10, 3: 25, 4: 30, 5: 12, 6: 5, 7: 40, 8: 8}
	mu         sync.Mutex
)

func consultar(c *gin.Context) {
	id, err := strconv.Atoi(c.Param("producto_id"))
	if err != nil {
		c.JSON(http.StatusBadRequest, gin.H{"error": "producto_id inválido"})
		return
	}

	mu.Lock()
	disponibles := inventario[id]
	mu.Unlock()

	c.JSON(http.StatusOK, gin.H{"producto_id": id, "disponibles": disponibles, "disponible": disponibles > 0})
}

func reservar(c *gin.Context) {
	var m Movimiento
	if err := c.ShouldBindJSON(&m); err != nil || m.ProductoID < 1 || m.Cantidad < 1 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "producto_id y cantidad (mayor a 0) son obligatorios"})
		return
	}

	mu.Lock()
	defer mu.Unlock()

	if inventario[m.ProductoID] < m.Cantidad {
		c.JSON(http.StatusBadRequest, gin.H{"error": "Stock insuficiente", "disponibles": inventario[m.ProductoID]})
		return
	}

	inventario[m.ProductoID] -= m.Cantidad
	c.JSON(http.StatusOK, gin.H{"producto_id": m.ProductoID, "reservadas": m.Cantidad, "disponibles": inventario[m.ProductoID]})
}

func reabastecer(c *gin.Context) {
	var m Movimiento
	if err := c.ShouldBindJSON(&m); err != nil || m.ProductoID < 1 || m.Cantidad < 1 {
		c.JSON(http.StatusBadRequest, gin.H{"error": "producto_id y cantidad (mayor a 0) son obligatorios"})
		return
	}

	mu.Lock()
	defer mu.Unlock()

	inventario[m.ProductoID] += m.Cantidad
	c.JSON(http.StatusOK, gin.H{"producto_id": m.ProductoID, "agregadas": m.Cantidad, "disponibles": inventario[m.ProductoID]})
}

func main() {
	r := gin.Default()

	r.GET("/api/inventario/:producto_id", consultar)
	r.POST("/api/inventario/reservar", reservar)
	r.POST("/api/inventario/reabastecer", reabastecer)

	r.NoRoute(func(c *gin.Context) {
		c.JSON(http.StatusNotFound, gin.H{"error": "Ruta no encontrada"})
	})

	r.Run(":8004")
}
