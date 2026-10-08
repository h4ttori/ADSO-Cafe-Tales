package com.cafesigev.util;

import java.nio.charset.StandardCharsets;
import java.util.LinkedHashMap;
import java.util.Map;
import java.util.regex.Pattern;

/** Validación de servidor de los datos de un usuario. El navegador valida también, pero aquí no se confía. */
public final class UsuarioValidador {

    public static final int MAX_NOMBRE = 120;
    public static final int MAX_EMAIL = 120;
    public static final int MIN_PASSWORD = 8;
    /** bcrypt ignora en silencio todo lo que pase de 72 bytes. */
    public static final int MAX_PASSWORD_BYTES = 72;

    private static final Pattern EMAIL = Pattern.compile("^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$");

    private UsuarioValidador() {
    }

    /**
     * @return errores por campo ({@code nombre}, {@code email}, {@code password}); vacío si todo es válido
     */
    public static Map<String, String> validar(String nombre, String email, String password,
                                              boolean exigirPassword) {
        Map<String, String> errores = new LinkedHashMap<>();

        if (nombre == null || nombre.isBlank()) {
            errores.put("nombre", "El nombre es obligatorio.");
        } else if (nombre.length() > MAX_NOMBRE) {
            errores.put("nombre", "El nombre no puede pasar de " + MAX_NOMBRE + " caracteres.");
        }

        if (email == null || email.isBlank()) {
            errores.put("email", "El correo es obligatorio.");
        } else if (email.length() > MAX_EMAIL || !EMAIL.matcher(email).matches()) {
            errores.put("email", "Escribe un correo válido.");
        }

        if (exigirPassword || (password != null && !password.isEmpty())) {
            if (password == null || password.isEmpty()) {
                errores.put("password", "La contraseña es obligatoria.");
            } else if (password.length() < MIN_PASSWORD) {
                errores.put("password", "La contraseña debe tener al menos " + MIN_PASSWORD + " caracteres.");
            } else if (password.getBytes(StandardCharsets.UTF_8).length > MAX_PASSWORD_BYTES) {
                errores.put("password", "La contraseña es demasiado larga.");
            }
        }
        return errores;
    }
}
