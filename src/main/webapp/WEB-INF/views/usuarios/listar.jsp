<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Usuarios"/>
</jsp:include>

<section class="tarjeta">
    <div class="encabezado">
        <h1>Usuarios</h1>
        <a class="boton boton-inline" href="${pageContext.request.contextPath}/usuarios/formulario">Nuevo usuario</a>
    </div>

    <c:choose>
        <c:when test="${param.msg == 'creado'}"><p class="aviso aviso-ok" role="status">Usuario creado.</p></c:when>
        <c:when test="${param.msg == 'actualizado'}"><p class="aviso aviso-ok" role="status">Usuario actualizado.</p></c:when>
        <c:when test="${param.msg == 'activado'}"><p class="aviso aviso-ok" role="status">Usuario activado.</p></c:when>
        <c:when test="${param.msg == 'desactivado'}"><p class="aviso aviso-ok" role="status">Usuario desactivado.</p></c:when>
        <c:when test="${param.msg == 'propio'}"><p class="aviso aviso-error" role="alert">No puedes desactivar tu propia cuenta.</p></c:when>
    </c:choose>

    <form method="get" action="${pageContext.request.contextPath}/usuarios" class="filtros">
        <div>
            <label for="rolId">Rol</label>
            <select id="rolId" name="rolId">
                <option value="">Todos</option>
                <c:forEach var="r" items="${roles}">
                    <option value="${r.id}" ${filtroRol == r.id ? 'selected' : ''}><c:out value="${r.nombre}"/></option>
                </c:forEach>
            </select>
        </div>
        <div>
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="" ${empty filtroEstado ? 'selected' : ''}>Todos</option>
                <option value="activo" ${filtroEstado == 'activo' ? 'selected' : ''}>Activos</option>
                <option value="inactivo" ${filtroEstado == 'inactivo' ? 'selected' : ''}>Inactivos</option>
            </select>
        </div>
        <button type="submit" class="boton boton-inline">Filtrar</button>
    </form>

    <c:choose>
        <c:when test="${empty usuarios}">
            <p class="nota">No hay usuarios con esos filtros.</p>
        </c:when>
        <c:otherwise>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead>
                        <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <c:forEach var="u" items="${usuarios}">
                            <tr>
                                <td><c:out value="${u.nombre}"/><c:if test="${u.insigniaBarista}"> <span class="insignia">Barista verificado</span></c:if></td>
                                <td><c:out value="${u.email}"/></td>
                                <td><c:out value="${u.rol.nombre}"/></td>
                                <td><span class="estado estado-${u.estado}"><c:out value="${u.estado}"/></span></td>
                                <td class="acciones">
                                    <a href="${pageContext.request.contextPath}/usuarios/formulario?id=${u.id}">Editar</a>
                                    <form method="post" action="${pageContext.request.contextPath}/usuarios/estado" class="en-linea">
                                        <input type="hidden" name="id" value="${u.id}">
                                        <c:choose>
                                            <c:when test="${u.activo}">
                                                <input type="hidden" name="estado" value="inactivo">
                                                <button type="submit" class="enlace">Desactivar</button>
                                            </c:when>
                                            <c:otherwise>
                                                <input type="hidden" name="estado" value="activo">
                                                <button type="submit" class="enlace">Activar</button>
                                            </c:otherwise>
                                        </c:choose>
                                    </form>
                                </td>
                            </tr>
                        </c:forEach>
                    </tbody>
                </table>
            </div>
        </c:otherwise>
    </c:choose>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
