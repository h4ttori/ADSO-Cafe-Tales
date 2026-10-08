package com.cafesigev.util;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;

import com.cafesigev.model.Resolucion;
import java.time.LocalDate;
import java.util.Map;
import org.junit.jupiter.api.Test;

class ResolucionValidadorTest {

    private static final LocalDate INICIO = LocalDate.of(2028, 1, 1);
    private static final LocalDate FIN = LocalDate.of(2029, 12, 31);

    @Test
    void ca1_datosValidosNoDanErrores() {
        assertTrue(ResolucionValidador.validar(3, "18764000005678", "FE2", 5001, 10000, INICIO, FIN).isEmpty());
    }

    @Test
    void ca3_rangoInvertidoSeRechaza() {
        Map<String, String> e = ResolucionValidador.validar(3, "1", "FE", 5000, 1, INICIO, FIN);
        assertEquals("El rango final no puede ser menor que el inicial.", e.get("rangoHasta"));
    }

    @Test
    void ca5_vigenciaInvertidaSeRechaza() {
        Map<String, String> e = ResolucionValidador.validar(3, "1", "FE", 1, 5000, FIN, INICIO);
        assertEquals("La fecha final no puede ser anterior a la inicial.", e.get("fechaHasta"));
    }

    @Test
    void rangoInicialDebeSerPositivo() {
        assertTrue(ResolucionValidador.validar(3, "1", "FE", 0, 10, INICIO, FIN).containsKey("rangoDesde"));
    }

    @Test
    void elVendedorEsObligatorio() {
        assertTrue(ResolucionValidador.validar(null, "1", "FE", 1, 10, INICIO, FIN).containsKey("vendedor"));
    }

    @Test
    void camposVaciosSeRechazan() {
        Map<String, String> e = ResolucionValidador.validar(null, " ", "", null, null, null, null);
        assertEquals(7, e.size());
    }

    @Test
    void ca2_usadosYDisponiblesSalenDelConsecutivo() {
        Resolucion r = resolucion(1, 5000, 4);
        assertEquals(4, r.getUsados());
        assertEquals(4996, r.getDisponibles());
    }

    @Test
    void ca1_recienRegistradaTieneCeroUsados() {
        Resolucion r = resolucion(5001, 10000, 5000);   // consecutivo_actual = rango_desde - 1
        assertEquals(0, r.getUsados());
        assertEquals(5000, r.getDisponibles());
        assertEquals(5000, r.getTotal());
    }

    @Test
    void ca6_alertaSoloCuandoQuedaMenosDel10PorCiento() {
        assertFalse(resolucion(1, 5000, 4500).isPocosNumeros());   // quedan 500 = 10 %: aún no
        assertTrue(resolucion(1, 5000, 4501).isPocosNumeros());    // quedan 499
        assertFalse(resolucion(1, 5000, 0).isPocosNumeros());
    }

    private static Resolucion resolucion(int desde, int hasta, int consecutivo) {
        Resolucion r = new Resolucion();
        r.setRangoDesde(desde);
        r.setRangoHasta(hasta);
        r.setConsecutivoActual(consecutivo);
        r.setEstado("activa");
        return r;
    }
}
