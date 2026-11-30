FROM golang:1.23-alpine AS build
WORKDIR /app
COPY go.mod main.go ./
RUN go mod tidy && CGO_ENABLED=0 go build -o api-inventario .

FROM alpine:3.20
WORKDIR /app
COPY --from=build /app/api-inventario .
ENV GIN_MODE=release
EXPOSE 8004
CMD ["./api-inventario"]
