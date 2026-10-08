package com.cafesigev.controller;

import com.cafesigev.dao.RolDAO;
import com.cafesigev.dao.UsuarioDAO;
import com.cafesigev.model.Rol;
import com.cafesigev.model.Usuario;
import com.cafesigev.util.Autorizacion;
import com.cafesigev.util.UsuarioValidador;
import jakarta.servlet.ServletException;
import jakarta.servlet.annotation.WebServlet;
import jakarta.servlet.http.HttpServlet;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import java.io.IOException;
import java.sql.SQLException;
import java.util.LinkedHashMap;
import java.util.Map;
import java.util.logging.Level;
import java.util.logging.Logger;

/** ABM de usuarios. Solo con el permiso {@code USR_ADMINISTRAR}. */
@WebServlet(urlPatterns = {"/usuarios", "/usuarios/formulario", "/usuarios/guardar", "/usuarios/estado"})
public class UsuarioController extends HttpServlet {

    private static final Logger LOG = Logger.getLogger(UsuarioController.class.getName());
    private static final String PERMISO = "USR_ADMINISTRAR";
    private static final String VISTA_LISTAR = "/WEB-INF/views/usuarios/listar.jsp";
    private static final String VISTA_FORMULARIO = "/WEB-INF/views/usuarios/formulario.jsp";

    private final UsuarioDAO usuarioDAO = new UsuarioDAO();
    private final RolDAO rolDAO = new RolDAO();

    @Override
    protected void doGet(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (!Autorizacion.tienePermiso(request, PERMISO)) {
            response.sendError(HttpServletResponse.SC_FORBIDDEN);
            return;
        }
        try {
            switch (request.getServletPath()) {
                case "/usuarios" -> listar(request, response);
                case "/usuarios/formulario" -> formulario(request, response);
                default -> response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            }
        } catch (SQLException e) {
            error(response, e);
        }
    }

    @Override
    protected void doPost(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (!Autorizacion.tienePermiso(request, PERMISO)) {
            response.sendError(HttpServletResponse.SC_FORBIDDEN);
            return;
        }
        try {
            switch (request.getServletPath()) {
                case "/usuarios/guardar" -> guardar(request, response);
                case "/usuarios/estado" -> cambiarEstado(request, response);
                default -> response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            }
        } catch (SQLException e) {
            error(response, e);
        }
    }

    private void listar(HttpServletRequest request, HttpServletResponse response)
            throws SQLException, ServletException, IOException {
        Integer rolId = entero(request.getParameter("rolId"));
        String estado = request.getParameter("estado");
        if (!"activo".equals(estado) && !"inactivo".equals(estado)) {
            estado = "";
        }
        request.setAttribute("usuarios", usuarioDAO.listar(rolId, estado));
        request.setAttribute("roles", rolDAO.listar());
        request.setAttribute("filtroRol", rolId);
        request.setAttribute("filtroEstado", estado);
        request.getRequestDispatcher(VISTA_LISTAR).forward(request, response);
    }

    private void formulario(HttpServletRequest request, HttpServletResponse response)
            throws SQLException, ServletException, IOException {
        Usuario u = new Usuario();
        Integer id = entero(request.getParameter("id"));
        if (id != null) {
            u = usuarioDAO.buscarPorId(id);
            if (u == null) {
                response.sendError(HttpServletResponse.SC_NOT_FOUND);
                return;
            }
        }
        mostrarFormulario(request, response, u, new LinkedHashMap<>());
    }

    private void guardar(HttpServletRequest request, HttpServletResponse response)
            throws SQLException, ServletException, IOException {
        int id = enteroONulo(request.getParameter("id"));
        boolean esNuevo = id == 0;

        String nombre = recortar(request.getParameter("nombre"));
        String email = recortar(request.getParameter("email"));
        String password = request.getParameter("password");
        Integer rolId = entero(request.getParameter("rolId"));

        Map<String, String> errores = UsuarioValidador.validar(nombre, email, esNuevo ? password : null, esNuevo);

        Rol rol = rolId == null ? null : rolDAO.buscarPorId(rolId);
        if (rol == null) {
            errores.put("rol", "Selecciona un rol válido.");
        }

        Usuario actual = null;
        if (!esNuevo) {
            actual = usuarioDAO.buscarPorId(id);
            if (actual == null) {
                response.sendError(HttpServletResponse.SC_NOT_FOUND);
                return;
            }
            // nadie se quita a sí mismo el acceso: quedaría fuera sin poder volver a entrar
            if (rol != null && id == usuarioSesion(request) && rol.getId() != actual.getRol().getId()) {
                errores.put("rol", "No puedes cambiar tu propio rol.");
            }
        }

        if (!errores.containsKey("email")) {
            Usuario existente = usuarioDAO.buscarPorEmail(email);
            if (existente != null && existente.getId() != id) {
                errores.put("email", "Ya existe un usuario con ese correo.");
            }
        }

        Usuario u = new Usuario();
        u.setId(id);
        u.setNombre(nombre);
        u.setEmail(email);
        u.setRol(rol);
        if (actual != null) {
            u.setEstado(actual.getEstado());
        }

        if (errores.isEmpty()) {
            try {
                if (esNuevo) {
                    usuarioDAO.guardar(u, password);
                } else {
                    usuarioDAO.actualizar(u);
                }
                response.sendRedirect(request.getContextPath() + "/usuarios?msg=" + (esNuevo ? "creado" : "actualizado"));
                return;
            } catch (SQLException e) {
                if (e.getErrorCode() != UsuarioDAO.MYSQL_DUPLICADO) {
                    throw e;
                }
                errores.put("email", "Ya existe un usuario con ese correo.");   // otra petición ganó la carrera
            }
        }
        mostrarFormulario(request, response, u, errores);
    }

    private void cambiarEstado(HttpServletRequest request, HttpServletResponse response)
            throws SQLException, IOException {
        Integer id = entero(request.getParameter("id"));
        String estado = request.getParameter("estado");
        if (id == null || (!"activo".equals(estado) && !"inactivo".equals(estado))) {
            response.sendError(HttpServletResponse.SC_BAD_REQUEST);
            return;
        }
        if (id == usuarioSesion(request) && "inactivo".equals(estado)) {
            response.sendRedirect(request.getContextPath() + "/usuarios?msg=propio");
            return;
        }
        boolean hecho = "activo".equals(estado) ? usuarioDAO.activar(id) : usuarioDAO.desactivar(id);
        if (!hecho) {
            response.sendError(HttpServletResponse.SC_NOT_FOUND);
            return;
        }
        response.sendRedirect(request.getContextPath() + "/usuarios?msg=" + ("activo".equals(estado) ? "activado" : "desactivado"));
    }

    private void mostrarFormulario(HttpServletRequest request, HttpServletResponse response, Usuario u,
                                   Map<String, String> errores) throws SQLException, ServletException, IOException {
        request.setAttribute("u", u);
        request.setAttribute("errores", errores);
        request.setAttribute("roles", rolDAO.listar());
        request.setAttribute("esNuevo", u.getId() == 0);
        request.getRequestDispatcher(VISTA_FORMULARIO).forward(request, response);
    }

    private static int usuarioSesion(HttpServletRequest request) {
        Object id = request.getSession().getAttribute(Autorizacion.ATTR_USUARIO_ID);
        return id instanceof Integer i ? i : -1;
    }

    private static Integer entero(String s) {
        try {
            return s == null || s.isBlank() ? null : Integer.valueOf(s.trim());
        } catch (NumberFormatException e) {
            return null;
        }
    }

    private static int enteroONulo(String s) {
        Integer n = entero(s);
        return n == null ? 0 : n;
    }

    private static String recortar(String s) {
        return s == null ? "" : s.trim();
    }

    private void error(HttpServletResponse response, SQLException e) throws IOException {
        LOG.log(Level.SEVERE, "Error en la administración de usuarios", e);
        response.sendError(HttpServletResponse.SC_INTERNAL_SERVER_ERROR);
    }
}
