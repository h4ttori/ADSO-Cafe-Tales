package com.cafesigev.util;

import jakarta.servlet.ServletContextEvent;
import jakarta.servlet.ServletContextListener;
import jakarta.servlet.annotation.WebListener;
import java.util.logging.Level;
import java.util.logging.Logger;

/**
 * Comprueba al arrancar que el DataSource {@code jdbc/cafesigev} esté
 * configurado y, si no, deja en el log un mensaje que dice qué falta y dónde.
 * No aborta el despliegue: así el login se puede ver mientras se termina de
 * configurar Tomcat, y cualquier consulta falla con el mismo mensaje claro.
 */
@WebListener
public class ArranqueListener implements ServletContextListener {

    private static final Logger LOG = Logger.getLogger(ArranqueListener.class.getName());

    @Override
    public void contextInitialized(ServletContextEvent evento) {
        try {
            ConexionBD.verificar();
            LOG.info("DataSource jdbc/cafesigev encontrado.");
        } catch (IllegalStateException e) {
            LOG.log(Level.SEVERE, e.getMessage());
        }
    }
}
