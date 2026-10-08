package com.cafesigev.filter;

import com.cafesigev.util.Autorizacion;
import jakarta.servlet.Filter;
import jakarta.servlet.FilterChain;
import jakarta.servlet.ServletException;
import jakarta.servlet.ServletRequest;
import jakarta.servlet.ServletResponse;
import jakarta.servlet.annotation.WebFilter;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import java.io.IOException;

/**
 * Control de acceso por zonas. La lógica de decisión vive en {@link ReglasAcceso};
 * aquí solo se traduce a redirección o 403.
 *
 * <p>Sin sesión → {@code /login}. Con sesión pero sin permiso → 403, no 404:
 * es más honesto y más fácil de depurar.
 */
@WebFilter("/*")
public class AutenticacionFilter implements Filter {

    @Override
    public void doFilter(ServletRequest req, ServletResponse res, FilterChain chain)
            throws IOException, ServletException {
        HttpServletRequest request = (HttpServletRequest) req;
        HttpServletResponse response = (HttpServletResponse) res;

        String ruta = request.getServletPath() + (request.getPathInfo() != null ? request.getPathInfo() : "");
        HttpSession sesion = request.getSession(false);

        switch (ReglasAcceso.evaluar(ruta, Autorizacion.permisosDe(sesion))) {
            case PERMITIR -> {
                if (sesion != null) {
                    // que el botón "atrás" no muestre páginas privadas tras cerrar sesión
                    response.setHeader("Cache-Control", "no-store");
                }
                chain.doFilter(req, res);
            }
            case IR_A_LOGIN -> response.sendRedirect(request.getContextPath() + "/login");
            case PROHIBIDO -> response.sendError(HttpServletResponse.SC_FORBIDDEN);
        }
    }
}
