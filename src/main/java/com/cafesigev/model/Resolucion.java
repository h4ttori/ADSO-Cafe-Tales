package com.cafesigev.model;

import java.time.LocalDate;

/** Resolución de facturación de la DIAN: prefijo, rango autorizado y vigencia. */
public class Resolucion {

    /** Por debajo de este porcentaje del rango sin usar se avisa que hay que pedir otra resolución. */
    public static final int PORCENTAJE_ALERTA = 10;

    private int id;
    private String numero;
    /** Usuario que factura con esta resolución; el prefijo es único por vendedor. */
    private int vendedorId;
    private String vendedorNombre;
    private String prefijo;
    private int rangoDesde;
    private int rangoHasta;
    /** Último número usado (no el siguiente); arranca en {@code rangoDesde - 1}. */
    private int consecutivoActual;
    private LocalDate fechaDesde;
    private LocalDate fechaHasta;
    private String estado;

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public String getNumero() {
        return numero;
    }

    public void setNumero(String numero) {
        this.numero = numero;
    }

    public int getVendedorId() {
        return vendedorId;
    }

    public void setVendedorId(int vendedorId) {
        this.vendedorId = vendedorId;
    }

    public String getVendedorNombre() {
        return vendedorNombre;
    }

    public void setVendedorNombre(String vendedorNombre) {
        this.vendedorNombre = vendedorNombre;
    }

    public String getPrefijo() {
        return prefijo;
    }

    public void setPrefijo(String prefijo) {
        this.prefijo = prefijo;
    }

    public int getRangoDesde() {
        return rangoDesde;
    }

    public void setRangoDesde(int rangoDesde) {
        this.rangoDesde = rangoDesde;
    }

    public int getRangoHasta() {
        return rangoHasta;
    }

    public void setRangoHasta(int rangoHasta) {
        this.rangoHasta = rangoHasta;
    }

    public int getConsecutivoActual() {
        return consecutivoActual;
    }

    public void setConsecutivoActual(int consecutivoActual) {
        this.consecutivoActual = consecutivoActual;
    }

    public LocalDate getFechaDesde() {
        return fechaDesde;
    }

    public void setFechaDesde(LocalDate fechaDesde) {
        this.fechaDesde = fechaDesde;
    }

    public LocalDate getFechaHasta() {
        return fechaHasta;
    }

    public void setFechaHasta(LocalDate fechaHasta) {
        this.fechaHasta = fechaHasta;
    }

    public String getEstado() {
        return estado;
    }

    public void setEstado(String estado) {
        this.estado = estado;
    }

    public boolean isActiva() {
        return "activa".equals(estado);
    }

    /** Total de números autorizados. */
    public int getTotal() {
        return rangoHasta - rangoDesde + 1;
    }

    /** Facturas ya emitidas con esta resolución. */
    public int getUsados() {
        return consecutivoActual - (rangoDesde - 1);
    }

    public int getDisponibles() {
        return rangoHasta - consecutivoActual;
    }

    public boolean isAgotada() {
        return consecutivoActual >= rangoHasta;
    }

    public boolean isVigente() {
        LocalDate hoy = LocalDate.now();
        return !hoy.isBefore(fechaDesde) && !hoy.isAfter(fechaHasta);
    }

    /** Activa y con menos del 10 % del rango sin usar (CA-6). */
    public boolean isPocosNumeros() {
        return isActiva() && getDisponibles() * 100 < getTotal() * PORCENTAJE_ALERTA;
    }
}
