<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Roles y permisos"/>
</jsp:include>

<section class="tarjeta">
    <h1>Roles y permisos</h1>

    <c:choose>
        <c:when test="${param.msg == 'guardado'}"><p class="aviso aviso-ok" role="status">Permisos guardados.</p></c:when>
        <c:when test="${param.msg == 'sinadmin'}"><p class="aviso aviso-error" role="alert">
            No se guardó: ningún rol quedaría con el permiso ROL_ADMINISTRAR y nadie podría volver a administrar los permisos.</p></c:when>
    </c:choose>

    <form method="get" action="${pageContext.request.contextPath}/roles/permisos" class="filtros">
        <div>
            <label for="rolId">Rol</label>
            <select id="rolId" name="rolId" data-autoenviar>
                <c:forEach var="r" items="${roles}">
                    <option value="${r.id}" ${rolSeleccionado.id == r.id ? 'selected' : ''}><c:out value="${r.nombre}"/></option>
                </c:forEach>
            </select>
        </div>
        <noscript><button type="submit" class="boton boton-inline">Ver</button></noscript>
    </form>

    <form method="post" action="${pageContext.request.contextPath}/roles/permisos/guardar">
        <input type="hidden" name="rolId" value="${rolSeleccionado.id}">

        <c:forEach var="modulo" items="${permisosPorModulo}">
            <fieldset class="modulo">
                <legend><c:out value="${modulo.key}"/></legend>
                <c:forEach var="p" items="${modulo.value}">
                    <label class="casilla">
                        <input type="checkbox" name="permiso" value="${p.id}" ${asignados.contains(p.id) ? 'checked' : ''}>
                        <span><code><c:out value="${p.codigo}"/></code> — <c:out value="${p.descripcion}"/></span>
                    </label>
                </c:forEach>
            </fieldset>
        </c:forEach>

        <p class="nota">Las sesiones ya abiertas conservan los permisos anteriores hasta que sus usuarios vuelvan a entrar.</p>
        <button type="submit" class="boton boton-inline">Guardar permisos de <c:out value="${rolSeleccionado.nombre}"/></button>
    </form>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
