<%@ page contentType="text/html;charset=UTF-8" language="java" isErrorPage="true" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="Error del servidor"/>
</jsp:include>
<section class="tarjeta">
    <h1>500 · Error del servidor</h1>
    <p>Ocurrió un problema al procesar la solicitud. Intenta de nuevo más tarde.</p>
    <p><a href="${pageContext.request.contextPath}/inicio">Volver al inicio</a></p>
</section>
<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
