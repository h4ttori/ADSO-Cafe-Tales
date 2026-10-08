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
import java.util.Map;
import java.util.logging.Level;
import java.util.logging.Logger;

/**
 * Auto-registro público. <strong>El rol lo fija el servidor</strong>: el parámetro {@code rol}
 * del formulario no se lee nunca, así que nadie puede auto-asignarse Administrador o Vendedor.
 */
@WebServlet("/registro")
public class RegistroController extends HttpServlet {

    private static final Logger LOG = Logger.getLogger(RegistroController.class.getName());
    private static final String VISTA = "/WEB-INF/views/registro.jsp";
    private static final String ROL_DE_AUTORREGISTRO = "Cliente";

    private final UsuarioDAO usuarioDAO = new UsuarioDAO();
    private final RolDAO rolDAO = new RolDAO();

    @Override
    protected void doGet(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        if (Autorizacion.permisosDe(request.getSession(false)) != null) {
            response.sendRedirect(request.getContextPath() + "/inicio");
            return;
        }
        request.getRequestDispatcher(VISTA).forward(request, response);
    }

    @Override
    protected void doPost(HttpServletRequest request, HttpServletResponse response)
            throws ServletException, IOException {
        String nombre = recortar(request.getParameter("nombre"));
        String email = recortar(request.getParameter("email"));
        String password = request.getParameter("password");
        String confirmacion = request.getParameter("confirmacion");

        Map<String, String> errores = UsuarioValidador.validar(nombre, email, password, true);
        if (!errores.containsKey("password") && !password.equals(confirmacion)) {
            errores.put("confirmacion", "Las contraseñas no coinciden.");
        }

        try {
            if (!errores.containsKey("email") && usuarioDAO.buscarPorEmail(email) != null) {
                errores.put("email", "Ya existe una cuenta con ese correo.");
            }

            if (errores.isEmpty()) {
                Rol cliente = rolDAO.buscarPorNombre(ROL_DE_AUTORREGISTRO);
                if (cliente == null) {
                    LOG.severe("No existe el rol '" + ROL_DE_AUTORREGISTRO + "' en la tabla roles");
                    response.sendError(HttpServletResponse.SC_INTERNAL_SERVER_ERROR);
                    return;
                }
                Usuario u = new Usuario();
                u.setNombre(nombre);
                u.setEmail(email);
                u.setRol(cliente);
                try {
                    usuarioDAO.guardar(u, password);
                    response.sendRedirect(request.getContextPath() + "/login?registrado=1");
                    return;
                } catch (SQLException e) {
                    if (e.getErrorCode() != UsuarioDAO.MYSQL_DUPLICADO) {
                        throw e;
                    }
                    errores.put("email", "Ya existe una cuenta con ese correo.");
                }
            }
        } catch (SQLException e) {
            LOG.log(Level.SEVERE, "Fallo en el auto-registro", e);
            response.sendError(HttpServletResponse.SC_INTERNAL_SERVER_ERROR);
            return;
        }

        request.setAttribute("errores", errores);
        request.setAttribute("nombre", nombre);
        request.setAttribute("email", email);       // las contraseñas nunca vuelven al formulario
        request.getRequestDispatcher(VISTA).forward(request, response);
    }

    private static String recortar(String s) {
        return s == null ? "" : s.trim();
    }
}
