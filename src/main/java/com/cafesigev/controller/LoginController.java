package com.cafesigev.controller;

import com.cafesigev.dao.PermisoDAO;
import com.cafesigev.dao.UsuarioDAO;
import com.cafesigev.model.Usuario;
import com.cafesigev.util.Autorizacion;
import jakarta.servlet.ServletException;
import jakarta.servlet.annotation.WebServlet;
import jakarta.servlet.http.HttpServlet;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import java.io.IOException;
import java.sql.SQLException;
import java.util.Set;
import java.util.logging.Level;
import java.util.logging.Logger;

@WebServlet(urlPatterns = {"/login", "/logout"})
public class LoginController extends HttpServlet {

    private static final Logger LOG = Logger.getLogger(LoginController.class.getName());
    private static final String VISTA = "/WEB-INF/views/login.jsp";
    private static final String MENSAJE_CREDENCIALES = "Usuario o contraseña incorrectos";
    private static final String MENSAJE_INACTIVA = "Tu cuenta está inactiva. Comunícate con la tienda.";

    private final UsuarioDAO usuarioDAO = new UsuarioDAO();
    private final PermisoDAO permisoDAO = new PermisoDAO();

    @Override
    protected void doGet(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if ("/logout".equals(request.getServletPath())) {
            HttpSession sesion = request.getSession(false);
            if (sesion != null) {
                sesion.invalidate();
            }
            response.sendRedirect(request.getContextPath() + "/login?salida=1");
            return;
        }
        if (Autorizacion.permisosDe(request.getSession(false)) != null) {
            response.sendRedirect(request.getContextPath() + "/inicio");
            return;
        }
        request.getRequestDispatcher(VISTA).forward(request, response);
    }

    @Override
    protected void doPost(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (!"/login".equals(request.getServletPath())) {
            response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            return;
        }

        String email = trim(request.getParameter("email"));
        String password = request.getParameter("password");

        if (email.isEmpty() || password == null || password.isEmpty()) {
            rechazar(request, response, email, HttpServletResponse.SC_OK, MENSAJE_CREDENCIALES);
            return;
        }

        try {
            Usuario usuario = usuarioDAO.autenticar(email, password);
            if (usuario == null) {
                // mismo mensaje para correo inexistente o clave errónea
                rechazar(request, response, email, HttpServletResponse.SC_OK, MENSAJE_CREDENCIALES);
                return;
            }
            if (!usuario.isActivo()) {
                // solo se llega aquí con la contraseña correcta: no revela nada a un tercero
                rechazar(request, response, email, HttpServletResponse.SC_OK, MENSAJE_INACTIVA);
                return;
            }

            Set<String> permisos = permisoDAO.codigosDeRol(usuario.getRol().getId());

            request.getSession(true);
            request.changeSessionId();          // cierra la puerta a la fijación de sesión
            HttpSession sesion = request.getSession();
            sesion.setAttribute(Autorizacion.ATTR_USUARIO, usuario);
            sesion.setAttribute(Autorizacion.ATTR_USUARIO_ID, usuario.getId());
            sesion.setAttribute(Autorizacion.ATTR_ROL, usuario.getRol().getNombre());
            sesion.setAttribute(Autorizacion.ATTR_PERMISOS, permisos);

            response.sendRedirect(request.getContextPath() + "/inicio");
        } catch (SQLException | IllegalStateException e) {
            LOG.log(Level.SEVERE, "Fallo al iniciar sesión", e);
            rechazar(request, response, email, HttpServletResponse.SC_INTERNAL_SERVER_ERROR,
                    "El servicio no está disponible en este momento. Intenta de nuevo más tarde.");
        }
    }

    private void rechazar(HttpServletRequest request, HttpServletResponse response, String email,
                          int estado, String mensaje) throws ServletException, IOException {
        request.setAttribute("error", mensaje);
        request.setAttribute("email", email);   // la contraseña nunca se devuelve al formulario
        response.setStatus(estado);
        request.getRequestDispatcher(VISTA).forward(request, response);
    }

    private static String trim(String s) {
        return s == null ? "" : s.trim();
    }
}
