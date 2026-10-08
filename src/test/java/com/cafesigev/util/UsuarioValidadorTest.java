package com.cafesigev.util;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;

import java.util.Map;
import org.junit.jupiter.api.Test;

class UsuarioValidadorTest {

    @Test
    void datosValidosNoDanErrores() {
        assertTrue(UsuarioValidador.validar("Ana Pérez", "ana@correo.com", "claveSegura1", true).isEmpty());
    }

    @Test
    void camposVaciosSeRechazan() {
        Map<String, String> e = UsuarioValidador.validar("  ", "", "", true);
        assertTrue(e.containsKey("nombre"));
        assertTrue(e.containsKey("email"));
        assertTrue(e.containsKey("password"));
    }

    @Test
    void correoMalFormadoSeRechaza() {
        for (String malo : new String[]{"ana", "ana@", "@x.com", "ana@x", "a na@x.com"}) {
            assertTrue(UsuarioValidador.validar("Ana", malo, "claveSegura1", true).containsKey("email"), malo);
        }
    }

    @Test
    void contrasenaCortaSeRechaza() {
        assertTrue(UsuarioValidador.validar("Ana", "a@x.co", "corta12", true).containsKey("password"));
        assertFalse(UsuarioValidador.validar("Ana", "a@x.co", "ocho888!", true).containsKey("password"));
    }

    @Test
    void contrasenaQuePasaDe72BytesSeRechaza() {
        // 40 caracteres de 2 bytes = 80 bytes: bcrypt la truncaría en silencio
        assertTrue(UsuarioValidador.validar("Ana", "a@x.co", "ñ".repeat(40), true).containsKey("password"));
    }

    @Test
    void enEdicionLaContrasenaEsOpcional() {
        assertTrue(UsuarioValidador.validar("Ana", "a@x.co", "", false).isEmpty());
        assertTrue(UsuarioValidador.validar("Ana", "a@x.co", null, false).isEmpty());
    }

    @Test
    void nombreDemasiadoLargoSeRechaza() {
        assertTrue(UsuarioValidador.validar("x".repeat(121), "a@x.co", "claveSegura1", true).containsKey("nombre"));
    }
}
