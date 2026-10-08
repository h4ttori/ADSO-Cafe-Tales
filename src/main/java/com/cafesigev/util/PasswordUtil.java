package com.cafesigev.util;

import org.mindrot.jbcrypt.BCrypt;

/**
 * Hash y verificación de contraseñas con bcrypt.
 *
 * <p>Para generar el hash del administrador sembrado:
 * {@code java -cp jbcrypt-0.4.jar:target/classes com.cafesigev.util.PasswordUtil MiClave}
 * (en Windows el separador del classpath es {@code ;}).
 */
public final class PasswordUtil {

    private static final int COSTO = 10;

    private PasswordUtil() {
    }

    public static String hashear(String passwordPlano) {
        return BCrypt.hashpw(passwordPlano, BCrypt.gensalt(COSTO));
    }

    /** Falso ante cualquier hash inválido (p. ej. el marcador del script de semilla). */
    public static boolean verificar(String passwordPlano, String hash) {
        if (passwordPlano == null || hash == null) {
            return false;
        }
        try {
            return BCrypt.checkpw(passwordPlano, hash);
        } catch (IllegalArgumentException e) {
            return false;
        }
    }

    public static void main(String[] args) {
        if (args.length != 1) {
            System.err.println("Uso: PasswordUtil <contraseña>");
            System.exit(1);
        }
        System.out.println(hashear(args[0]));
    }
}
