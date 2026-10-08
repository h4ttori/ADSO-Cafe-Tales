package com.cafesigev.util;

import java.sql.Connection;
import java.sql.SQLException;
import javax.naming.InitialContext;
import javax.naming.NamingException;
import javax.sql.DataSource;   // javax, no jakarta: JDBC y JNDI no migraron

/**
 * Punto único de acceso a la base de datos. La conexión sale del pool que
 * publica Tomcat (DataSource JNDI {@code jdbc/cafesigev}); aquí no hay URL ni
 * credenciales.
 *
 * <p>Con pool, {@code close()} devuelve la conexión en vez de cerrarla: toda
 * operación transaccional debe restablecer {@code setAutoCommit(true)} antes
 * de cerrar.
 */
public final class ConexionBD {

    public static final String NOMBRE_JNDI = "java:comp/env/jdbc/cafesigev";

    private static volatile DataSource ds;

    private ConexionBD() {
    }

    public static Connection obtenerConexion() throws SQLException {
        return dataSource().getConnection();
    }

    /** Falla con un mensaje claro si el DataSource no está configurado. */
    public static void verificar() {
        dataSource();
    }

    private static DataSource dataSource() {
        DataSource actual = ds;
        if (actual == null) {
            synchronized (ConexionBD.class) {
                actual = ds;
                if (actual == null) {
                    try {
                        actual = (DataSource) new InitialContext().lookup(NOMBRE_JNDI);
                    } catch (NamingException e) {
                        throw new IllegalStateException(
                                "No se encontró el DataSource jdbc/cafesigev. Revisa el <Resource> en "
                              + "conf/server.xml de Tomcat y el <ResourceLink> en META-INF/context.xml. "
                              + "El bloque exacto está en README.md.", e);
                    }
                    ds = actual;
                }
            }
        }
        return actual;
    }
}
