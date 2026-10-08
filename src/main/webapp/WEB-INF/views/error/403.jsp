<%@ page contentType="text/html;charset=UTF-8" language="java" isErrorPage="true" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Acceso denegado"/>
</jsp:include>
<section class="tarjeta">
    <h1>403 · Acceso denegado</h1>
    <p>Tu cuenta no tiene permiso para ver esta página.</p>
    <p><a href="${pageContext.request.contextPath}/inicio">Volver al inicio</a></p>
</section>
<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
