package com.cafesigev.controller;

import com.cafesigev.dao.PermisoDAO;
import com.cafesigev.dao.RolDAO;
import com.cafesigev.model.Permiso;
import com.cafesigev.model.Rol;
import com.cafesigev.util.Autorizacion;
import jakarta.servlet.ServletException;
import jakarta.servlet.annotation.WebServlet;
import jakarta.servlet.http.HttpServlet;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import java.io.IOException;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.HashSet;
import java.util.List;
import java.util.Set;
import java.util.logging.Level;
import java.util.logging.Logger;

/** Matriz de permisos por rol. Exige {@code ROL_ADMINISTRAR}. */
@WebServlet(urlPatterns = {"/roles/permisos", "/roles/permisos/guardar"})
public class RolPermisoController extends HttpServlet {

    private static final Logger LOG = Logger.getLogger(RolPermisoController.class.getName());
    private static final String PERMISO = "ROL_ADMINISTRAR";

    private final RolDAO rolDAO = new RolDAO();
    private final PermisoDAO permisoDAO = new PermisoDAO();

    @Override
    protected void doGet(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (!Autorizacion.tienePermiso(request, PERMISO)) {
            response.sendError(HttpServletResponse.SC_FORBIDDEN);
            return;
        }
        if (!"/roles/permisos".equals(request.getServletPath())) {
            response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            return;
        }
        try {
            List<Rol> roles = rolDAO.listar();
            Rol seleccionado = elegir(roles, entero(request.getParameter("rolId")));
            if (seleccionado == null) {
                response.sendError(HttpServletResponse.SC_NOT_FOUND);
                return;
            }
            request.setAttribute("roles", roles);
            request.setAttribute("rolSeleccionado", seleccionado);
            request.setAttribute("permisosPorModulo", permisoDAO.listarPorModulo());
            request.setAttribute("asignados", permisoDAO.idsDeRol(seleccionado.getId()));
            request.getRequestDispatcher("/WEB-INF/views/usuarios/permisos.jsp").forward(request, response);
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
        if (!"/roles/permisos/guardar".equals(request.getServletPath())) {
            response.sendError(HttpServletResponse.SC_METHOD_NOT_ALLOWED);
            return;
        }
        Integer rolId = entero(request.getParameter("rolId"));
        String base = request.getContextPath() + "/roles/permisos?rolId=" + rolId;
        try {
            if (rolId == null || rolDAO.buscarPorId(rolId) == null) {
                response.sendError(HttpServletResponse.SC_BAD_REQUEST);
                return;
            }

            // Solo se aceptan ids que existen en el catálogo; lo demás se ignora
            Set<Integer> validos = new HashSet<>();
            for (Permiso p : permisoDAO.listarTodos()) {
                validos.add(p.getId());
            }
            List<Integer> elegidos = new ArrayList<>();
            String[] enviados = request.getParameterValues("permiso");
            if (enviados != null) {
                for (String s : enviados) {
                    Integer id = entero(s);
                    if (id != null && validos.contains(id) && !elegidos.contains(id)) {
                        elegidos.add(id);
                    }
                }
            }

            boolean guardado = permisoDAO.reemplazarPermisosDeRol(rolId, elegidos);
            response.sendRedirect(base + "&msg=" + (guardado ? "guardado" : "sinadmin"));
        } catch (SQLException e) {
            error(response, e);
        }
    }

    private static Rol elegir(List<Rol> roles, Integer id) {
        if (roles.isEmpty()) {
            return null;
        }
        for (Rol r : roles) {
            if (id != null && r.getId() == id) {
                return r;
            }
        }
        return roles.get(0);
    }

    private static Integer entero(String s) {
        try {
            return s == null || s.isBlank() ? null : Integer.valueOf(s.trim());
        } catch (NumberFormatException e) {
            return null;
        }
    }

    private void error(HttpServletResponse response, SQLException e) throws IOException {
        LOG.log(Level.SEVERE, "Error en la matriz de permisos", e);
        response.sendError(HttpServletResponse.SC_INTERNAL_SERVER_ERROR);
    }
}
