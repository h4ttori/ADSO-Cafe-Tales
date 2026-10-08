<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Inicio"/>
</jsp:include>

<section class="tarjeta">
    <h1>Bienvenido, <c:out value="${usuario.nombre}"/></h1>
    <p>Rol: <strong><c:out value="${rol}"/></strong> · <c:out value="${permisos.size()}"/> permisos cargados.</p>
    <p class="nota">Los módulos irán apareciendo en el menú a medida que se implementen.</p>
</section>

<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
